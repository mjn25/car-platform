<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdRevision;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\TehranClock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * C §10.1/§10.2 — the ONLY write path for ad moderation in admin code
 * (C-T23). Every status change rides the machine (T3 approve, T4 reject,
 * T10 suspend, T11 unsuspend) so the history, the visibility events and the
 * critical ad.status_changed audit come for free. Opening the review page
 * claims the ad with a SOFT 10-minute lock (§5.4, C-T19); the claimant can
 * re-enter and act, a decided ad releases its claim, and a DOUBLE CLICK is
 * idempotent — one transition, one log (C-T22). The admin field edit passes
 * row_version, the full E §7 validation and the ads.edit_locked gate, and
 * keeps an admin_edit revision.
 */
final class AdAdminService
{
    /** C §5.4: the soft lock lives 10 minutes. */
    private const CLAIM_MINUTES = 10;

    /** §10.2: the fields a plain ads.edit may change. */
    private const FREE_FIELDS = ['price', 'price_type', 'sale_type', 'city_id', 'color', 'fuel_type', 'gearbox', 'body_condition', 'mileage', 'description'];

    /** §10.2: brand/model/year/condition-zero change ONLY with ads.edit_locked (★). */
    private const LOCKED_FIELDS = ['brand_id', 'model_id', 'trim_id', 'year', 'condition'];

    private function __construct() {}

    /** Opens (or refreshes) the reviewer's claim; another admin's live claim refuses. */
    public static function claim(Ad $ad, int $adminId): void
    {
        $now = TehranClock::now()->utc();
        DB::table('review_claims')->where('ad_id', (int) $ad->id)->where('expires_at', '<', $now)->delete();

        $claim = DB::table('review_claims')->where('ad_id', (int) $ad->id)->first();
        if ($claim !== null && (int) $claim->admin_id !== $adminId) {
            throw new AdClaimException(__('admin.ads.in_review'));
        }
        if ($claim !== null) {
            DB::table('review_claims')->where('ad_id', (int) $ad->id)->update([
                'claimed_at' => $now,
                'expires_at' => $now->copy()->addMinutes(self::CLAIM_MINUTES),
            ]);

            return;
        }

        DB::table('review_claims')->insert([
            'ad_id' => (int) $ad->id,
            'admin_id' => $adminId,
            'claimed_at' => $now,
            'expires_at' => $now->copy()->addMinutes(self::CLAIM_MINUTES),
        ]);
    }

    /** C §8.4: the claimant may free the ad before deciding. */
    public static function release(Ad $ad, int $adminId): void
    {
        DB::table('review_claims')->where('ad_id', (int) $ad->id)->where('admin_id', $adminId)->delete();
    }

    /** §10.1 (T3): approve a pending ad; idempotent and claim-guarded. */
    public static function approve(Ad $ad, object $admin): Ad
    {
        $fresh = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
        if ((string) $fresh->status === Ad::STATUS_ACTIVE) {
            return $fresh; // double click: already decided
        }

        self::enforceClaim($fresh, (int) $admin->id);
        $approved = AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_ACTIVE, 'admin', (int) $admin->id);
        self::release($approved, (int) $admin->id);

        return $approved->fresh();
    }

    /** §10.1 (T4): reject with the public reason (mandatory) + the internal one; C-T24. */
    public static function reject(Ad $ad, object $admin, string $reasonPublic, ?string $reasonInternal): Ad
    {
        $fresh = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
        if ((string) $fresh->status === Ad::STATUS_REJECTED) {
            return $fresh; // double click: already decided (C-T22)
        }

        self::enforceClaim($fresh, (int) $admin->id);
        $rejected = AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_REJECTED, 'admin', (int) $admin->id, null, $reasonPublic, $reasonInternal);
        self::release($rejected, (int) $admin->id);

        return $rejected->fresh();
    }

    /** §10.2 (T10): suspend an active/pending ad with both reasons. */
    public static function suspend(Ad $ad, object $admin, string $reasonPublic, ?string $reasonInternal): Ad
    {
        $fresh = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
        if ((string) $fresh->status === Ad::STATUS_SUSPENDED) {
            return $fresh; // double click
        }

        return AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_SUSPENDED, 'admin', (int) $admin->id, null, $reasonPublic, $reasonInternal);
    }

    /** §10.2 (T11): lift the suspension — back to active, lifetime preserved. */
    public static function unsuspend(Ad $ad, object $admin): Ad
    {
        $fresh = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
        if ((string) $fresh->status !== Ad::STATUS_SUSPENDED) {
            throw new RuntimeException(__('admin.ads.invalid_transition'));
        }

        return AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_ACTIVE, 'admin', (int) $admin->id);
    }

    /**
     * §10.2: apply the admin field edit — row_version + full E §7 validation
     * (contentViolations NOT bypassed), the locked fields only with the ★
     * permission, an admin_edit revision and the ad.edited audit carrying
     * the changed field NAMES and the short reason.
     *
     * @param  array<string, mixed>  $input
     * @return list<string> the changed field names
     */
    public static function edit(Ad $ad, object $admin, array $input, bool $canEditLocked): array
    {
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '') {
            throw new AdValidationException(['reason' => __('admin.ads.edit_reason_required')]);
        }

        $allowed = $canEditLocked ? [...self::FREE_FIELDS, ...self::LOCKED_FIELDS] : self::FREE_FIELDS;

        return DB::transaction(function () use ($ad, $admin, $input, $allowed, $reason): array {
            $locked = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);

            if ((int) ($input['row_version'] ?? -1) !== (int) $locked->row_version) {
                throw new AdValidationException(['row_version' => __('ads.errors.stale_form')]);
            }

            // the admin form is PARTIAL over the full record: untouched fields
            // keep their row values so the full E §7 validation passes
            $merged = array_merge($locked->only($allowed), array_intersect_key($input, array_flip($allowed)));

            // §10.2: the same E §7 rules apply to admin edits
            [$errors, $data] = AdValidator::checkSoft($merged);
            if ($errors !== []) {
                throw new AdValidationException($errors);
            }
            $data = array_intersect_key($data, array_flip($allowed));

            $changed = [];
            foreach ($data as $field => $value) {
                if ((string) $locked->getAttribute((string) $field) !== (string) $value) {
                    $changed[] = (string) $field;
                }
            }

            AdRevision::create([
                'ad_id' => (int) $locked->id,
                'kind' => 'admin_edit',
                'snapshot' => $locked->only(AdValidator::fields()),
                'changed_fields' => $changed,
                'changed_by_type' => 'admin',
                'changed_by_id' => (int) $admin->id,
                'created_at' => now('UTC'),
            ]);

            $locked->fill($data);
            $locked->row_version += 1;
            $locked->save();

            AuditLogger::record(
                'ad.edited',
                Actor::admin((int) $admin->id),
                Subject::make('ad', (int) $locked->id),
                ['fields' => implode(',', $changed), 'reason' => $reason],
                false
            );

            return $changed;
        }, 3);
    }

    /** C-T19: only the claimant (or nobody) may decide. */
    private static function enforceClaim(Ad $ad, int $adminId): void
    {
        $claim = DB::table('review_claims')->where('ad_id', (int) $ad->id)->first();
        if ($claim === null || (int) $claim->admin_id === $adminId) {
            return;
        }
        if ($claim->expires_at !== null && TehranClock::now()->utc()->lte(Carbon::parse($claim->expires_at))) {
            throw new AdClaimException(__('admin.ads.in_review'));
        }
    }
}
