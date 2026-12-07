<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Contracts\AdDraftData;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Events\AdBumped;
use App\Modules\Ads\Events\AdPendingReview;
use App\Modules\Ads\Events\AdSubmitted;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdImage;
use App\Modules\Ads\Models\AdRevision;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Packages\Support\CreditService;
use App\Modules\Packages\Support\SubscriptionService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * E §6: the ad flows. createDraft (§6.1, T1), saveDraft (§6.3, soft
 * validation), submit (§6.2 — the EXACT step order, everything inside one
 * transaction with the ad AND user rows locked; the ad stays draft/rejected
 * on ANY step failure).
 */
final class AdService
{
    /** E §6.1 [assumption]: open drafts per user. */
    private const MAX_OPEN_DRAFTS = 10;

    /** T1: create an empty draft; contact_phone is a SNAPSHOT of the account. */
    public static function createDraft(object $user): Ad
    {
        $record = app(UserDirectory::class)->find((int) $user->id);
        if ($record === null || $record->status !== 'active') {
            // E-T05: a suspended/banned user can never open a draft
            throw new RuntimeException(__('ads.errors.user_not_active'));
        }

        $openDrafts = Ad::query()
            ->where('user_id', (int) $user->id)
            ->where('status', Ad::STATUS_DRAFT)
            ->count();
        if ($openDrafts >= self::MAX_OPEN_DRAFTS) {
            throw new RuntimeException(__('ads.errors.draft_limit'));
        }

        return AdStateMachine::createDraft([
            'user_id' => (int) $user->id,
            'contact_phone' => $record->phone,
            'description' => '',
        ], 'user', (int) $user->id);
    }

    /**
     * §6.3: soft save of a draft — provided fields only; the ad stays draft.
     *
     * @param  array<string, mixed>  $input
     */
    public static function saveDraft(Ad $ad, int $userId, array $input): Ad
    {
        if ((int) $ad->user_id !== $userId) {
            abort(404); // §13.1: existence is not disclosed to non-owners
        }
        if ($ad->status !== Ad::STATUS_DRAFT) {
            // S4 scope: only draft editing lives here (rejected edit = S6)
            throw new AdSubmitException(__('ads.errors.not_editable'));
        }

        [$errors, $data] = AdValidator::checkSoft($input);
        if ($errors !== []) {
            throw new AdValidationException($errors);
        }

        $ad->fill($data);
        $ad->row_version += 1;
        $ad->save();

        return $ad->fresh() ?? $ad;
    }

    /**
     * §6.2: the submit pipeline. Steps run in the documented order; ANY
     * failure keeps the ad in draft/rejected. Status may end ONLY in
     * pending_review (never active — E-T15).
     *
     * @throws AdValidationException field errors
     * @throws AdSubmitException already-submitted / limits
     */
    public static function submit(Ad $ad, object $user): Ad
    {
        [$submitted] = DB::transaction(function () use ($ad, $user): array {
            // 1: lock the ad row AND the user row (limits vs concurrent submits)
            $locked = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
            $userRow = DB::table('users')->where('id', (int) $user->id)->lockForUpdate()->first();

            // 2: idempotency (double click / two tabs) — E-T03
            if (! in_array($locked->status, [Ad::STATUS_DRAFT, Ad::STATUS_REJECTED], true)) {
                throw new AdSubmitException(__('ads.errors.already_submitted'));
            }

            // 3: user must be active
            if ($userRow === null || $userRow->status !== 'active') {
                throw new RuntimeException(__('ads.errors.user_not_active'));
            }

            // 4: FULL field validation (§7) on the STORED data
            [$errors] = AdValidator::checkFull($locked->only(AdValidator::fields()));
            if ($errors !== []) {
                throw new AdValidationException($errors);
            }

            // 5: image count between min and max
            $minImages = (int) Settings::get('ads.min_images');
            $maxImages = (int) Settings::get('ads.max_images');
            $imageCount = AdImage::query()->where('ad_id', (int) $locked->id)->whereNull('deleted_at')->count();
            if ($imageCount < $minImages) {
                // E-T14
                throw new AdValidationException(['images' => __('ads.validation.images_min', ['n' => $minImages])]);
            }
            if ($imageCount > $maxImages) {
                throw new AdValidationException(['images' => __('ads.validation.images_max', ['n' => $maxImages])]);
            }

            // 6: content violations — hard, field error on description (§7.2)
            $gate = app(ModerationGate::class);
            [$brandName, $modelName] = self::catalogNames((int) $locked->brand_id, (int) $locked->model_id);
            $violations = $gate->contentViolations(new AdDraftData(
                (string) $locked->description,
                (string) ($locked->title ?? ''),
                $brandName,
                $modelName
            ));
            if ($violations !== []) {
                throw new AdValidationException(['description' => implode(' ', $violations)]);
            }

            // 7: limits — NOT a rejection; the ad stays draft with a retry time (E-T18)
            $limits = $gate->checkLimits($user, $locked, 'submit');
            if (! $limits->ok) {
                $retry = $limits->retryAt !== null ? ' '.$limits->retryAt->format('Y-m-d H:i') : '';
                throw new AdSubmitException(__('ads.errors.limit_reached', ['reason' => (string) $limits->reason]).$retry);
            }

            // 8: title/slug built ONCE (frozen afterwards, E-T20); resubmit revision
            $wasRejected = $locked->status === Ad::STATUS_REJECTED;
            if ($locked->first_submitted_at === null) {
                [$title, $slug] = self::buildTitleSlug($locked);
                $locked->title = $title;
                $locked->slug = $slug;
                $locked->save(); // persist BEFORE the machine reloads the row
            }
            if ($wasRejected) {
                // E-T19: resubmission snapshots the fields BEFORE the re-entry
                self::writeRevision($locked, 'resubmit', 'user', (int) $user->id);
            }

            // 9: T2 → pending_review (NEVER active directly)
            $from = (string) $locked->status;
            $transitioned = AdStateMachine::transition($locked, Ad::STATUS_PENDING_REVIEW, 'user', (int) $user->id, 'SUBMIT');

            // 10: ad.submitted audit (decision = the review mode the ad entered)
            AuditLogger::record(
                'ad.submitted',
                Actor::user((int) $user->id),
                Subject::make('ad', (int) $transitioned->id),
                ['decision' => (string) $transitioned->review_mode],
                false
            );

            return [$transitioned, $from];
        }, 3);

        // 11: events AFTER commit (E §12)
        event(new AdSubmitted((int) $submitted->id, (int) $user->id, Ad::STATUS_PENDING_REVIEW));
        event(new AdPendingReview((int) $submitted->id, (string) $submitted->review_mode, 'submit'));

        return $submitted;
    }

    /** §6.4: title/slug are generated from the catalog and frozen at first submit. */
    /** @return array{0: string, 1: string} */
    private static function buildTitleSlug(Ad $ad): array
    {
        $brand = DB::table('brands')->where('id', (int) $ad->brand_id)->first();
        $model = DB::table('car_models')->where('id', (int) $ad->model_id)->first();
        $trim = $ad->trim_id !== null ? DB::table('trims')->where('id', (int) $ad->trim_id)->first() : null;

        $year = (int) $ad->year;
        $titleYear = Normalizer::faDigits((string) $year); // Persian digits in the display title

        $title = ($brand->name_fa ?? '').' '.($model->name_fa ?? '');
        $slug = ($brand->slug ?? '').'-'.($model->slug ?? '');
        if ($trim !== null) {
            $title .= ' ['.$trim->name_fa.']';
            if ($trim->slug !== null && $trim->slug !== '') {
                $slug .= '-'.$trim->slug;
            }
        }
        $title .= ' '.$titleYear;
        $slug .= '-'.$year;

        $slug = strtolower((string) preg_replace('/[^a-z0-9-]+/', '-', $slug));
        $slug = (string) preg_replace('/-+/', '-', trim($slug, '-'));

        return [mb_substr($title, 0, 160), mb_substr($slug, 0, 190)];
    }

    /** @return array{0: string, 1: string} */
    private static function catalogNames(int $brandId, int $modelId): array
    {
        $brand = DB::table('brands')->where('id', $brandId)->first();
        $model = DB::table('car_models')->where('id', $modelId)->first();

        return [(string) ($brand->name_fa ?? ''), (string) ($model->name_fa ?? '')];
    }

    private static function writeRevision(Ad $ad, string $kind, string $byType, int $byId): void
    {
        AdRevision::create([
            'ad_id' => (int) $ad->id,
            'kind' => $kind,
            'snapshot' => $ad->only(AdValidator::fields()),
            'changed_fields' => null,
            'changed_by_type' => $byType,
            'changed_by_id' => $byId,
            'created_at' => now('UTC'),
        ]);
    }

    /**
     * §8.4 (T8): the owner takes the ad off the market. Sold is allowed ONLY
     * from active/expired (§13.2); the ad leaves the public query immediately
     * and G answers 410 for it from now on.
     */
    public static function markSold(Ad $ad, int $userId): Ad
    {
        if ((int) $ad->user_id !== $userId) {
            abort(404); // §13.1: existence is not disclosed
        }
        if (! in_array((string) $ad->status, [Ad::STATUS_ACTIVE, Ad::STATUS_EXPIRED], true)) {
            abort(403); // §13.2: sold only for active (and expired)
        }

        $from = (string) $ad->status;
        $sold = AdStateMachine::transition($ad, Ad::STATUS_SOLD, 'user', $userId);
        AdStateMachine::dispatchEvents($sold, $from, Ad::STATUS_SOLD, 'user', $userId, null);

        return $sold;
    }

    /**
     * §8.4 (T9): the owner deletes the ad — SOFT (deleted_at only); the row,
     * the history and the image rows stay for the purge of module L. Allowed
     * from the five writable states; a SOLD ad is history and not deletable.
     */
    public static function delete(Ad $ad, int $userId): Ad
    {
        if ($ad->trashed()) {
            abort(404); // already deleted: existence is not disclosed twice
        }
        if ((int) $ad->user_id !== $userId) {
            abort(404);
        }
        if (! in_array((string) $ad->status, [
            Ad::STATUS_DRAFT, Ad::STATUS_PENDING_REVIEW, Ad::STATUS_REJECTED, Ad::STATUS_ACTIVE, Ad::STATUS_EXPIRED,
        ], true)) {
            abort(403); // T9 has no sold → deleted
        }

        $from = (string) $ad->status;
        $deleted = AdStateMachine::transition($ad, Ad::STATUS_DELETED, 'user', $userId);
        AdStateMachine::dispatchEvents($deleted, $from, Ad::STATUS_DELETED, 'user', $userId, null);

        return $deleted;
    }

    /**
     * §8.2 (T7): the owner renews an EXPIRED ad. Every precondition failure
     * carries ITS message (§8.2); the effect is the full T7 — back to
     * pending_review with renewed_count++ — and the approval afterwards
     * gives a FRESH lifetime because expires_at has already passed.
     */
    public static function renew(Ad $ad, object $user): Ad
    {
        $userId = (int) $user->id;
        if ((int) $ad->user_id !== $userId) {
            abort(404); // §13.1: existence is not disclosed
        }

        $windowDays = (int) Settings::get('ads.renew.window_days');
        $maxTimes = (int) Settings::get('ads.renew.max_times');

        $renewed = DB::transaction(function () use ($ad, $user, $userId, $windowDays, $maxTimes): Ad {
            $locked = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);

            // §8.2 preconditions, in the documented order
            if ((string) $locked->status !== Ad::STATUS_EXPIRED) {
                throw new AdSubmitException(__('ads.errors.renew_only_expired'));
            }
            $endedAt = $locked->ended_at;
            if ($windowDays > 0 && ($endedAt === null || TehranClock::now()->gt($endedAt->copy()->addDays($windowDays)))) {
                throw new AdSubmitException(__('ads.errors.renew_window_passed'));
            }
            if ($maxTimes > 0 && (int) $locked->renewed_count >= $maxTimes) {
                throw new AdSubmitException(__('ads.errors.renew_max_reached'));
            }
            $limits = app(ModerationGate::class)->checkLimits($user, $locked, 'renew');
            if (! $limits->ok) {
                $retry = $limits->retryAt !== null ? ' '.$limits->retryAt->format('Y-m-d H:i') : '';
                throw new AdSubmitException(__('ads.errors.limit_reached', ['reason' => (string) $limits->reason]).$retry);
            }

            $fresh = AdStateMachine::transition($locked, Ad::STATUS_PENDING_REVIEW, 'user', $userId, 'RENEW');
            AuditLogger::record('ad.renewed', Actor::user($userId), Subject::make('ad', (int) $fresh->id));

            return $fresh;
        }, 3);

        // events AFTER commit (E §12)
        $fresh = Ad::query()->findOrFail((int) $ad->id);
        AdStateMachine::dispatchEvents($fresh, Ad::STATUS_EXPIRED, Ad::STATUS_PENDING_REVIEW, 'user', $userId, 'RENEW');
        event(new AdPendingReview((int) $ad->id, (string) $fresh->review_mode, 'renew'));

        return $fresh;
    }

    /**
     * §8.3: the owner bumps an ACTIVE ad — free quota until monetization.
     * The quotas count the TEHRAN calendar day (E-T38) under the ad row
     * lock; a bump NEVER touches expires_at.
     */
    /** The owner-scoped lookup the panels and bulk actions must go through. */
    public static function findOwned(int $adId, int $userId): ?Ad
    {
        return Ad::query()->withTrashed()
            ->where('user_id', $userId)
            ->find($adId);
    }

    public static function bump(Ad $ad, int $userId): Ad
    {
        if ((int) $ad->user_id !== $userId) {
            abort(404); // §13.1: existence is not disclosed
        }

        // M §4.3: a business user always carries the trial (idempotent) so the
        // manual bump can spend its credit; personal users skip the ledger path
        if ((string) DB::table('users')->where('id', $userId)->value('type') !== 'personal') {
            app(SubscriptionService::class)->ensureTrial(DB::table('users')->where('id', $userId)->first());
        }

        $bumped = DB::transaction(function () use ($ad, $userId): Ad {
            $locked = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);
            if ((string) $locked->status !== Ad::STATUS_ACTIVE) {
                abort(403); // §13.2: bump only for active
            }

            // M-T22: a business user spends ledger credit per manual bump —
            // insufficient balance rejects with a clear message (personal
            // users keep the settings-only path)
            $isBusiness = (string) DB::table('users')->where('id', $userId)->value('type') !== 'personal';
            if ($isBusiness && ! CreditService::spend($userId, 1, 'ad', (int) $locked->id)) {
                throw new AdSubmitException(__('packages.bump_no_credit'));
            }

            [$dayStart, $dayEnd] = self::tehranDayWindow();
            $perAd = (int) Settings::get('ads.bump.per_ad_per_day');
            $perUser = (int) Settings::get('ads.bump.per_user_per_day');
            if ($perAd > 0 && DB::table('ad_bumps')->where('ad_id', (int) $locked->id)
                ->whereBetween('bumped_at', [$dayStart, $dayEnd])->count() >= $perAd) {
                throw new AdSubmitException(__('ads.errors.bump_daily_limit'));
            }
            if ($perUser > 0 && DB::table('ad_bumps')->join('ads', 'ads.id', '=', 'ad_bumps.ad_id')
                ->where('ads.user_id', $userId)->whereBetween('ad_bumps.bumped_at', [$dayStart, $dayEnd])->count() >= $perUser) {
                throw new AdSubmitException(__('ads.errors.bump_daily_limit'));
            }

            DB::table('ad_bumps')->insert([
                'ad_id' => (int) $locked->id,
                'user_id' => $userId,
                'bumped_at' => now('UTC'),
            ]);
            // E §8.3: ads.bumped_at is the LADDER column the public listing orders by
            DB::table('ads')->where('id', (int) $locked->id)->update(['bumped_at' => now('UTC')]);
            AuditLogger::record('ad.bumped', Actor::user($userId), Subject::make('ad', (int) $locked->id));

            return $locked;
        }, 3);

        event(new AdBumped((int) $ad->id)); // after commit (E §12)

        return $bumped;
    }

    /** The [start, end] of the CURRENT Tehran calendar day, as UTC datetimes (§8.3).
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private static function tehranDayWindow(): array
    {
        $now = TehranClock::now();

        return [$now->copy()->startOfDay()->setTimezone('UTC'), $now->copy()->endOfDay()->setTimezone('UTC')];
    }
}
