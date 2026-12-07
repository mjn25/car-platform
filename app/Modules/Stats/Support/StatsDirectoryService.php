<?php

namespace App\Modules\Stats\Support;

use App\Modules\Core\Contracts\AdStatsDirectory;
use Illuminate\Support\Facades\DB;

/**
 * The N module's real directory, bound over the Core null implementation.
 * The ad purge (E) deletes an ad's counters through THIS contract only.
 */
final class StatsDirectoryService implements AdStatsDirectory
{
    public function purgeForAd(int $adId): void
    {
        DB::table('ad_daily_stats')->where('ad_id', $adId)->delete();
        DB::table('ad_stat_dedupe')->where('ad_id', $adId)->delete();
    }

    /** @return array<string, int> */
    public function countersForAd(int $adId): array
    {
        $totals = AdStatsQuery::forAd($adId);

        return [
            'impressions' => $totals['impressions'],
            'views' => $totals['views'],
            'phone_reveals' => $totals['phone_reveals'],
        ];
    }
}
