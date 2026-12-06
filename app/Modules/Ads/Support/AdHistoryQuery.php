<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Database\Eloquent\Builder;

/**
 * E §11.2 — the owner's history (module J renders the list and its tabs:
 * active / pending review / needs fixing / archive). The CURRENT states are
 * always visible (draft only until its TTL); the INACTIVE ones are visible
 * only while `retention_anchor_at` sits inside
 * `retention.user_view_months`. The query MUST include trashed rows: a
 * deleted ad still belongs to the history until the purge of module L.
 */
final class AdHistoryQuery
{
    private function __construct() {}

    /** @return Builder<Ad> */
    public static function forUser(object $user): Builder
    {
        $months = max(1, (int) Settings::get('retention.user_view_months'));
        $cutoff = TehranClock::now()->subMonths($months)->setTimezone('UTC');

        return Ad::query()->withTrashed()
            ->where('user_id', (int) $user->id)
            ->where(function (Builder $query) use ($cutoff): void {
                $query->whereIn('status', [
                    Ad::STATUS_ACTIVE, Ad::STATUS_PENDING_REVIEW, Ad::STATUS_DRAFT, Ad::STATUS_REJECTED,
                ])->orWhere('retention_anchor_at', '>=', $cutoff);
            });
    }
}
