<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;

/**
 * E §13.1 (duplicate) + J §4.3 — : a NEW draft copied
 * from an INACTIVE ad (expired/sold/deleted/suspended/rejected). The
 * locked fields are per-ad locks, so the copy's catalog fields arrive
 * PREFILLED but unlocked (J §4.3 explicitly frees them). Images, status,
 * dates and the generated title/slug are not carried over. The owner
 * comes from the caller (the route already resolved it) — no cross-module
 * model import.
 */
final class AdCloner
{
    private function __construct() {}

    public static function isCloneable(string $status): bool
    {
        return in_array($status, [
            Ad::STATUS_EXPIRED, Ad::STATUS_SOLD, Ad::STATUS_DELETED, Ad::STATUS_SUSPENDED, Ad::STATUS_REJECTED,
        ], true);
    }

    public static function toDraft(Ad $ad, object $owner): Ad
    {
        $draft = AdService::createDraft($owner);
        AdService::saveDraft($draft, (int) $owner->id, collect($ad->only(AdValidator::fields()))
            ->except(['title', 'slug'])
            ->all());

        return $draft->fresh();
    }
}
