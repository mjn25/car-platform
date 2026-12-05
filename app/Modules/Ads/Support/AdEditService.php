<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Events\AdEdited;
use App\Modules\Ads\Events\AdPendingReview;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdImage;
use App\Modules\Ads\Models\AdRevision;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;

/**
 * E §8.1 — one edit session on a PUBLISHED ad (S5 uses it for the pictures):
 * step 4: the revision carries the state BEFORE the change (a snapshot of
 * the ad fields plus the live image ids); step 6: T12 back to pending_review
 * through the machine — the ONLY status write path; step 7: the ad.edited
 * audit with the field names; step 8: the events, after the commit.
 */
final class AdEditService
{
    /** The history row's rule for every picture edit on a published ad. */
    public const RULE_EDIT = 'EDIT';

    public const KIND_EDIT = 'edit';

    private function __construct() {}

    /**
     * Step 4: the state BEFORE the change. The caller holds the ad row locked.
     *
     * @param  list<string>  $fields
     */
    public static function open(Ad $locked, int $userId, array $fields): void
    {
        $snapshot = $locked->only(AdValidator::fields());
        $snapshot['image_ids'] = AdImage::query()
            ->where('ad_id', (int) $locked->id)
            ->whereNull('deleted_at')
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        AdRevision::create([
            'ad_id' => (int) $locked->id,
            'kind' => self::KIND_EDIT,
            'snapshot' => $snapshot,
            'changed_fields' => $fields,
            'changed_by_type' => 'user',
            'changed_by_id' => $userId,
            'created_at' => now('UTC'),
        ]);
    }

    /**
     * Steps 6/7: T12 through the machine (history + ad.status_changed) and
     * the ad.edited audit — the NAMES of the changed fields only.
     *
     * @param  list<string>  $fields
     */
    public static function close(Ad $locked, int $userId, array $fields): void
    {
        AdStateMachine::transition($locked, Ad::STATUS_PENDING_REVIEW, 'user', $userId, self::RULE_EDIT);

        AuditLogger::record(
            'ad.edited',
            Actor::user($userId),
            Subject::make('ad', (int) $locked->id),
            ['fields' => implode(',', $fields)],
            false
        );
    }

    /**
     * Step 8: everything the rest of the system must hear about the edit —
     * called AFTER the transaction has committed, on the fresh row.
     *
     * @param  list<string>  $fields
     */
    public static function announce(Ad $ad, array $fields, int $userId): void
    {
        event(new AdEdited((int) $ad->id, $fields));

        AdStateMachine::dispatchEvents($ad, Ad::STATUS_ACTIVE, Ad::STATUS_PENDING_REVIEW, 'user', $userId, self::RULE_EDIT);

        // T12 has just set the review mode on the row; the reason here is the edit
        event(new AdPendingReview((int) $ad->id, (string) ($ad->review_mode ?? 'auto'), 'edit'));
    }
}
