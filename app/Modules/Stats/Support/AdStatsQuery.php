<?php

namespace App\Modules\Stats\Support;

use App\Modules\Core\Support\TehranClock;
use Illuminate\Support\Facades\DB;

/**
 * N §7 — the read side: totals per period and the daily series, both on
 * Tehran calendar days. Reached by the owner's panel, the showroom stats
 * page and the admin ad detail; never by any public output (N-T27).
 */
final class AdStatsQuery
{
    /** @return array{impressions: int, views: int, phone_reveals: int, unique_views: int, unique_phone_reveals: int, updated_at: ?string} */
    public static function forAd(int $adId, ?string $from = null, ?string $until = null): array
    {
        $q = DB::table('ad_daily_stats')->where('ad_id', $adId);
        if ($from !== null) {
            $q->where('stat_date', '>=', $from);
        }
        if ($until !== null) {
            $q->where('stat_date', '<=', $until);
        }
        $row = (array) (clone $q)->selectRaw('COALESCE(SUM(impressions),0) AS impressions, COALESCE(SUM(views),0) AS views, COALESCE(SUM(phone_reveals),0) AS phone_reveals, COALESCE(SUM(unique_views),0) AS unique_views, COALESCE(SUM(unique_phone_reveals),0) AS unique_phone_reveals, MAX(updated_at) AS updated_at')->first();
        $last = DB::table('ad_daily_stats')->where('ad_id', $adId)->max('updated_at');

        return [
            'impressions' => (int) $row['impressions'],
            'views' => (int) $row['views'],
            'phone_reveals' => (int) $row['phone_reveals'],
            'unique_views' => (int) $row['unique_views'],
            'unique_phone_reveals' => (int) $row['unique_phone_reveals'],
            'updated_at' => $last !== null ? (string) $last : null,
        ];
    }

    /**
     * The daily series over the last N Tehran days (oldest first) —
     * the chart's three series.
     *
     * @return list<array{date: string, impressions: int, views: int, phone_reveals: int}>
     */
    public static function dailySeries(int $adId, int $days): array
    {
        $from = TehranClock::now()->subDays($days - 1)->toDateString();
        $rows = DB::table('ad_daily_stats')->where('ad_id', $adId)
            ->where('stat_date', '>=', $from)
            ->orderBy('stat_date')->get()->keyBy('stat_date');

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = TehranClock::now()->subDays($i)->toDateString();
            $row = (array) ($rows[$date] ?? []);
            $out[] = [
                'date' => $date,
                'impressions' => (int) ($row['impressions'] ?? 0),
                'views' => (int) ($row['views'] ?? 0),
                'phone_reveals' => (int) ($row['phone_reveals'] ?? 0),
            ];
        }

        return $out;
    }

    /** J §4.4 — the showroom aggregate over the user's OWN ads (J-T18). */
    /** @return array{impressions: int, views: int, phone_reveals: int} */
    public static function totalsForUser(int $userId, int $days): array
    {
        $from = TehranClock::now()->subDays($days - 1)->toDateString();
        $sums = (array) DB::table('ad_daily_stats')->join('ads', 'ads.id', '=', 'ad_daily_stats.ad_id')
            ->where('ads.user_id', $userId)->whereNull('ads.deleted_at')
            ->where('ad_daily_stats.stat_date', '>=', $from)
            ->selectRaw('COALESCE(SUM(impressions),0) AS impressions, COALESCE(SUM(views),0) AS views, COALESCE(SUM(phone_reveals),0) AS phone_reveals')
            ->first();

        return [
            'impressions' => (int) $sums['impressions'],
            'views' => (int) $sums['views'],
            'phone_reveals' => (int) $sums['phone_reveals'],
        ];
    }

    /** J-T19 — the per-ad CSV rows for the OWN ads (row-capped, no visitor data). */
    /** @return list<array{int, string, string, int, int, int}> */
    public static function csvForUser(int $userId, int $days, int $maxRows = 5000): array
    {
        $from = TehranClock::now()->subDays($days - 1)->toDateString();

        return DB::table('ad_daily_stats')->join('ads', 'ads.id', '=', 'ad_daily_stats.ad_id')
            ->where('ads.user_id', $userId)->whereNull('ads.deleted_at')
            ->where('ad_daily_stats.stat_date', '>=', $from)
            ->orderBy('ad_daily_stats.stat_date')->limit($maxRows)
            ->get(['ad_daily_stats.ad_id', 'ads.title', 'ad_daily_stats.stat_date', 'ad_daily_stats.impressions', 'ad_daily_stats.views', 'ad_daily_stats.phone_reveals'])
            ->map(static fn (object $r): array => [
                (int) $r->ad_id,
                (string) $r->title,
                (string) $r->stat_date,
                (int) $r->impressions,
                (int) $r->views,
                (int) $r->phone_reveals,
            ])->all();
    }
}
