<?php

namespace App\Modules\Stats\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Stats\Support\AdStatsQuery;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * N §7 — the owner's stats page: three cards, the daily chart, the period
 * switch (7/30 days, since publication), the «approximate» caption. Owner
 * only — a foreign ad is 404 (N-T24). The showroom CSV export (J-T19)
 * carries a row cap and no visitor data.
 */
final class AdStatsController extends Controller
{
    private const MAX_CSV_ROWS = 5000;

    public function forAd(Request $request, int $ad): ViewContract
    {
        $ad = DB::table('ads')->where('id', $ad)->where('user_id', (int) $request->user()->id)->first();
        if ($ad === null) {
            abort(404); // N-T24: existence is not disclosed
        }

        // US-N-01: the period switch — today, 7 days, 30 days, since publication;
        // everything is a TEHRAN calendar day
        $period = (string) $request->query('period', '7');
        if (! in_array($period, ['today', '7', '30', 'all'], true)) {
            $period = '7'; // the doc's default
        }
        $today = now('Asia/Tehran');
        $days = match ($period) {
            'today' => 1,
            'all' => max(1, min(90, (int) $today->diffInDays($ad->first_published_at ?? $today) + 1)),
            default => (int) $period,
        };
        $from = $period === 'all' && $ad->first_published_at !== null
            ? max(Carbon::parse($ad->first_published_at)->setTimezone('Asia/Tehran')->toDateString(), $today->copy()->subDays(89)->toDateString())
            : $today->copy()->subDays($days - 1)->toDateString();
        $totals = AdStatsQuery::forAd((int) $ad->id, $from);

        // US-N-01: an ad that was never published has no stats yet
        $noStatsYet = in_array((string) $ad->status, ['draft', 'pending_review', 'rejected'], true)
            && $totals['impressions'] === 0 && $totals['views'] === 0 && $totals['phone_reveals'] === 0;

        return view('panel.ads.stats', [
            'ad' => $ad,
            'totals' => $totals,
            'series' => AdStatsQuery::dailySeries((int) $ad->id, $days),
            'period' => $period,
            'noStatsYet' => $noStatsYet,
            'ctr' => self::rate($totals['views'], $totals['impressions']),
            'callRate' => self::rate($totals['phone_reveals'], $totals['views']),
            'lastUpdate' => $totals['updated_at'] !== null
                ? TehranClock::toJalali(Carbon::parse($totals['updated_at']))
                : null,
        ]);
    }

    /** J §4.4 — the showroom aggregate page: 7/30-day totals + the top ads. */
    public function showroom(Request $request): ViewContract
    {
        $user = $request->user();
        $days7 = AdStatsQuery::totalsForUser((int) $user->id, 7);
        $days30 = AdStatsQuery::totalsForUser((int) $user->id, 30);
        $top = AdStatsQuery::csvForUser((int) $user->id, 30, 5);

        return view('showroom.stats', [
            'days7' => $days7,
            'days30' => $days30,
            'top' => $top,
        ]);
    }

    /** J-T19 — the CSV of the OWN ads' stats: capped, formula-safe, no visitor data. */
    public function csv(Request $request): StreamedResponse
    {
        $rows = AdStatsQuery::csvForUser((int) $request->user()->id, 30, self::MAX_CSV_ROWS);

        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel's Persian
            fputcsv($out, ['ad_id', 'title', 'date', 'impressions', 'views', 'phone_reveals']);
            foreach ($rows as $row) {
                $row[1] = self::csvSafe((string) $row[1]); // neutralize =+-@ formulas
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'stats.csv', ['Cache-Control' => 'no-store']);
    }

    /** J-T19: a leading formula character gets a safe apostrophe. */
    private static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    /** views ÷ base, 0-1 rounded; zero denominator → null (rendered as «—»). */
    private static function rate(int $numerator, int $denominator): ?float
    {
        if ($denominator === 0) {
            return null;
        }

        return round($numerator / $denominator, 2);
    }
}
