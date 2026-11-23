<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Events\AdStatusChanged;
use App\Modules\Ads\Events\AdVisibilityChanged;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdStatusHistory;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * E §5.1: the ONLY write path over ads.status (E-T04, architecture test).
 * Every transition: lockForUpdate + re-check, its documented side effects,
 * one ad_status_history row, one A audit row (critical for
 * active/suspended/rejected destinations, E-T49), events AFTER commit.
 * There is NO draft/rejected → active except the admin row T14 (E-T63).
 */
final class AdStateMachine
{
    /** Rule code of the admin-only direct creation (T14). */
    public const RULE_ADMIN_CREATED = 'ADMIN_CREATED';

    /** @var list<array{0: string, 1: string, 2: ?string}> [from, to, rule] */
    private const TRANSITION_ROWS = [
        [Ad::STATUS_DRAFT, Ad::STATUS_PENDING_REVIEW, null],           // T2 submit
        [Ad::STATUS_REJECTED, Ad::STATUS_PENDING_REVIEW, null],        // T2 resubmit (E-T19)
        [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_ACTIVE, null],          // T3 approve
        [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_REJECTED, null],        // T4 reject
        [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_PENDING_REVIEW, null],  // T5 auto → manual
        [Ad::STATUS_ACTIVE, Ad::STATUS_EXPIRED, null],                 // T6 job
        [Ad::STATUS_EXPIRED, Ad::STATUS_PENDING_REVIEW, null],         // T7 renew
        [Ad::STATUS_ACTIVE, Ad::STATUS_SOLD, null],                    // T8 sold
        [Ad::STATUS_EXPIRED, Ad::STATUS_SOLD, null],                   // T8 (sold from expired, §13.2)
        [Ad::STATUS_DRAFT, Ad::STATUS_DELETED, null],                  // T9/T13
        [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_DELETED, null],         // T9
        [Ad::STATUS_REJECTED, Ad::STATUS_DELETED, null],               // T9
        [Ad::STATUS_ACTIVE, Ad::STATUS_DELETED, null],                 // T9
        [Ad::STATUS_EXPIRED, Ad::STATUS_DELETED, null],                // T9
        [Ad::STATUS_ACTIVE, Ad::STATUS_SUSPENDED, null],               // T10 admin
        [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_SUSPENDED, null],       // T10 admin
        [Ad::STATUS_SUSPENDED, Ad::STATUS_ACTIVE, null],               // T11 admin
        [Ad::STATUS_SUSPENDED, Ad::STATUS_REJECTED, null],             // T11 admin
        [Ad::STATUS_SUSPENDED, Ad::STATUS_DELETED, null],              // T11 admin
        [Ad::STATUS_ACTIVE, Ad::STATUS_PENDING_REVIEW, null],          // T12 edit
        [Ad::STATUS_DRAFT, Ad::STATUS_ACTIVE, self::RULE_ADMIN_CREATED], // T14 admin only
    ];

    /** Exposed for the E-T63 architecture test.
     *
     * @return list<array{0: string, 1: string, 2: ?string}>
     */
    public static function TRANSITIONS(): array
    {
        return self::TRANSITION_ROWS;
    }

    /** T1: (new) → draft. Called by AdService::createDraft with a validated owner. */
    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function createDraft(array $attributes, string $actorType, ?int $actorId): Ad
    {
        $userId = (int) ($attributes['user_id'] ?? 0);
        unset($attributes['user_id']);
        $attributes['description'] ??= '';      // §6.1: a draft starts empty
        $attributes['contact_phone'] ??= '';    // the service always passes the real snapshot
        $ad = new Ad($attributes);

        return DB::transaction(function () use ($ad, $userId, $actorType, $actorId): Ad {
            $ad->user_id = $userId;    // system column — set ONLY here, inside the machine
            $ad->status = Ad::STATUS_DRAFT; // the single allowed direct assignment
            $ad->save();

            self::writeHistory($ad, null, Ad::STATUS_DRAFT, $actorType, $actorId, null, null, null);
            AuditLogger::record('ad.created', self::actor($actorType, $actorId), Subject::make('ad', (int) $ad->id), [], false);

            return $ad;
        });
    }

    /**
     * The single transition entry point. Side effects per E §5.1.
     *
     * @param  string|null  $reasonPublic  mandatory for → rejected/suspended
     */
    public static function transition(
        Ad $ad,
        string $to,
        string $actorType,
        ?int $actorId,
        ?string $ruleCode = null,
        ?string $reasonPublic = null,
        ?string $reasonInternal = null,
    ): Ad {
        return DB::transaction(function () use ($ad, $to, $actorType, $actorId, $ruleCode, $reasonPublic, $reasonInternal): Ad {
            $locked = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
            $from = (string) $locked->status;

            if (! self::allowed($from, $to, $ruleCode, $actorType)) {
                throw new RuntimeException("illegal ad transition: {$from} → {$to}");
            }
            $reasonPublic = $reasonPublic !== null ? trim($reasonPublic) : null;
            if (in_array($to, [Ad::STATUS_REJECTED, Ad::STATUS_SUSPENDED], true)
                && ($reasonPublic === null || $reasonPublic === '')) {
                throw new RuntimeException('a public reason is required for '.$to);
            }
            if ($to === Ad::STATUS_REJECTED && $actorType === 'admin' && mb_strlen((string) $reasonPublic) < 10) {
                throw new RuntimeException('admin rejection needs a public reason of at least 10 characters');
            }

            $now = now('UTC');
            $locked->row_version += 1;
            $locked->status = $to; // THE transition — only this line may write status

            switch (true) {
                case $to === Ad::STATUS_PENDING_REVIEW && in_array($from, [Ad::STATUS_DRAFT, Ad::STATUS_REJECTED, Ad::STATUS_EXPIRED], true):
                    // T2 submit / T7 renew — review mode from settings, first-submit lock
                    $locked->review_mode = self::initialReviewMode();
                    $locked->pending_since = $now;
                    $locked->submitted_at = $now;
                    $locked->first_submitted_at ??= $now;
                    $locked->retention_anchor_at = null;
                    $locked->ended_at = null;
                    if ($from === Ad::STATUS_EXPIRED) {
                        $locked->renewed_count += 1; // T7
                    }
                    break;

                case $to === Ad::STATUS_ACTIVE && in_array($from, [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_SUSPENDED, Ad::STATUS_DRAFT], true):
                    // T3 approve / T11 reinstate / T14 admin direct
                    $locked->first_published_at ??= $now;
                    $locked->last_activated_at = $now;
                    $locked->review_mode = null;
                    $locked->pending_since = null;
                    $locked->retention_anchor_at = null;
                    $locked->reject_reason_public = null;
                    $locked->reject_reason_internal = null;
                    $locked->rejected_by = null;
                    if ($from === Ad::STATUS_DRAFT) {
                        $locked->created_by_admin_id = $actorId; // T14
                    }
                    if ($locked->expires_at === null || $locked->expires_at->lte($now)) {
                        // fresh lifetime for the first publish / renew — an EDIT must NOT renew (T12)
                        $locked->expires_at = $now->copy()->addDays((int) Settings::get('ads.active_days'));
                    }
                    break;

                case $to === Ad::STATUS_REJECTED:
                    // T4 / T11 suspended → rejected
                    $locked->rejected_by = $actorType; // system|admin
                    $locked->reject_reason_public = $reasonPublic;
                    $locked->reject_reason_internal = $reasonInternal;
                    $locked->retention_anchor_at = $now;
                    $locked->pending_since = null;
                    $locked->review_mode = null;
                    break;

                case $to === Ad::STATUS_PENDING_REVIEW && $from === Ad::STATUS_ACTIVE:
                    // T12 edit — expires_at UNTOUCHED (E-T23)
                    $locked->review_mode = self::initialReviewMode();
                    $locked->pending_since = $now;
                    $locked->retention_anchor_at = null;
                    break;

                case $to === Ad::STATUS_PENDING_REVIEW && $from === Ad::STATUS_PENDING_REVIEW:
                    // T5 auto → manual (SLA or gate review)
                    $locked->review_mode = 'manual';
                    break;

                case $to === Ad::STATUS_EXPIRED:
                    // T6 — ended_at = expires_at, anchor = expires_at (E §11.1)
                    $locked->ended_at = $locked->expires_at;
                    $locked->retention_anchor_at = $locked->expires_at;
                    break;

                case $to === Ad::STATUS_SOLD:
                    // T8
                    $locked->ended_at = $now;
                    $locked->retention_anchor_at = $now;
                    break;

                case $to === Ad::STATUS_DELETED:
                    // T9 user delete / T13 draft TTL / T11 suspended → deleted
                    $locked->deleted_at = $now;
                    $locked->ended_at = $now;
                    $locked->retention_anchor_at = $now;
                    $locked->pending_since = null;
                    $locked->review_mode = null;
                    break;

                case $to === Ad::STATUS_SUSPENDED:
                    // T10
                    $locked->retention_anchor_at = $now;
                    $locked->pending_since = null;
                    $locked->review_mode = null;
                    break;
            }

            $locked->save();

            self::writeHistory($locked, $from, $to, $actorType, $actorId, $ruleCode, $reasonPublic, $reasonInternal);

            // critical for active/suspended/rejected destinations (E-T49) — the
            // meta carries from/to/rule and the REASON only, never ad text
            AuditLogger::record(
                'ad.status_changed',
                self::actor($actorType, $actorId),
                Subject::make('ad', (int) $locked->id),
                ['from' => $from, 'to' => $to, 'reason' => $reasonInternal ?? ($reasonPublic ?? ''), 'rule' => $ruleCode ?? ''],
                in_array($to, [Ad::STATUS_ACTIVE, Ad::STATUS_SUSPENDED, Ad::STATUS_REJECTED], true)
            );

            return $locked;
        }, 3);
    }

    /** @internal called right AFTER the transition transaction commits. */
    public static function dispatchEvents(Ad $ad, string $from, string $to, string $actorType, ?int $actorId, ?string $ruleCode): void
    {
        event(new AdStatusChanged((int) $ad->id, $from, $to, $actorType, $ruleCode));

        $becamePublic = $to === Ad::STATUS_ACTIVE && $from !== Ad::STATUS_ACTIVE;
        $wentPrivate = $from === Ad::STATUS_ACTIVE && $to !== Ad::STATUS_ACTIVE;
        $wentPending = $to === Ad::STATUS_PENDING_REVIEW && $from !== Ad::STATUS_PENDING_REVIEW;

        if ($becamePublic) {
            event(new AdVisibilityChanged((int) $ad->id, true, false));
        } elseif ($wentPrivate) {
            event(new AdVisibilityChanged((int) $ad->id, false, $to === Ad::STATUS_PENDING_REVIEW));
        } elseif ($wentPending) {
            event(new AdVisibilityChanged((int) $ad->id, false, true));
        }
    }

    /** The transition result wrapper: machine + post-commit events. */
    public static function transitionAndNotify(
        Ad $ad,
        string $to,
        string $actorType,
        ?int $actorId,
        ?string $ruleCode = null,
        ?string $reasonPublic = null,
        ?string $reasonInternal = null,
    ): Ad {
        $from = (string) $ad->status;
        $transitioned = self::transition($ad, $to, $actorType, $actorId, $ruleCode, $reasonPublic, $reasonInternal);
        self::dispatchEvents($transitioned, $from, $to, $actorType, $actorId, $ruleCode);

        return $transitioned;
    }

    private static function allowed(string $from, string $to, ?string $ruleCode, string $actorType): bool
    {
        foreach (self::TRANSITION_ROWS as [$rowFrom, $rowTo, $rowRule]) {
            if ($rowFrom === $from && $rowTo === $to) {
                // T14 requires the ADMIN_CREATED rule AND an admin actor
                if ($rowRule !== null && ($ruleCode !== $rowRule || $actorType !== 'admin')) {
                    return false;
                }

                return true;
            }
        }

        return false;
    }

    /** ads.moderation_mode: auto_then_manual → auto, manual_only → manual (E-T15). */
    private static function initialReviewMode(): string
    {
        return Settings::get('ads.moderation_mode') === 'manual_only' ? 'manual' : 'auto';
    }

    private static function actor(string $actorType, ?int $actorId): Actor
    {
        return match ($actorType) {
            'admin' => Actor::admin((int) $actorId),
            'user' => Actor::user((int) $actorId),
            'system' => Actor::system(),
            default => Actor::guest(),
        };
    }

    private static function writeHistory(Ad $ad, ?string $from, string $to, string $actorType, ?int $actorId, ?string $ruleCode, ?string $reasonPublic, ?string $reasonInternal): void
    {
        AdStatusHistory::create([
            'ad_id' => (int) $ad->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'rule_code' => $ruleCode,
            'reason_public' => $reasonPublic,
            'reason_internal' => $reasonInternal,
            'created_at' => now('UTC'),
        ]);
    }
}
