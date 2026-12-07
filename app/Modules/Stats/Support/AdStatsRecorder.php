<?php

namespace App\Modules\Stats\Support;

use App\Modules\Core\Support\TehranClock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * N §5/§6 — the counter recorder. The dedupe ledger is INSERT-IGNORE and
 * only the rows that actually inserted bump the aggregate counters with
 * ONE upsert query per request (N-T10). No audit log is ever written here
 * (N-T22: high volume); a DB error must never reach the visitor (N §5.2.12).
 */
final class AdStatsRecorder
{
    public const KIND_IMPRESSION = 1;

    public const KIND_VIEW = 2;

    public const KIND_PHONE = 3;

    /**
     * The beacon core (POST /e). `$t` is 'imp' or 'view'; the ids are
     * pre-validated ACTIVE ad ids (bots/owner/foreign-origin filtered out
     * upstream).
     *
     * @param  list<int>  $ids
     */
    public function recordBeacon(Request $request, string $t, array $ids): void
    {
        $hash = VisitorHash::from($request);
        $kind = $t === 'imp' ? self::KIND_IMPRESSION : self::KIND_VIEW;
        $bucket = VisitorHash::bucket();
        $day = VisitorHash::dayBucket();

        try {
            // which of these (id, kind, hash, bucket) rows are new?
            $existing = DB::table('ad_stat_dedupe')->whereIn('ad_id', $ids)
                ->where('kind', $kind)->where('visitor_hash', $hash)->where('bucket', $bucket)
                ->pluck('ad_id')->all();
            $fresh = array_values(array_diff($ids, $existing));
            if ($fresh === []) {
                return;
            }
            $rows = [];
            foreach ($fresh as $id) {
                $rows[] = ['ad_id' => (int) $id, 'kind' => $kind, 'visitor_hash' => $hash, 'bucket' => $bucket, 'created_at' => now('UTC')];
            }
            DB::table('ad_stat_dedupe')->insertOrIgnore($rows);
            // re-diff in case of a concurrent race: only REAL inserts count
            $inserted = DB::table('ad_stat_dedupe')->whereIn('ad_id', $fresh)
                ->where('kind', $kind)->where('visitor_hash', $hash)->where('bucket', $bucket)
                ->pluck('ad_id')->all();
            if ($inserted === []) {
                return;
            }

            // unique views: a second, daily bucket row (N §5.2.9)
            $uniqueIds = [];
            if ($kind === self::KIND_VIEW) {
                $uniqExisting = DB::table('ad_stat_dedupe')->whereIn('ad_id', $inserted)
                    ->where('kind', self::KIND_VIEW)->where('visitor_hash', $hash)->where('bucket', $day)
                    ->pluck('ad_id')->all();
                $uniqFresh = array_diff($inserted, $uniqExisting);
                if ($uniqFresh !== []) {
                    $rows = [];
                    foreach ($uniqFresh as $id) {
                        $rows[] = ['ad_id' => (int) $id, 'kind' => self::KIND_VIEW, 'visitor_hash' => $hash, 'bucket' => $day, 'created_at' => now('UTC')];
                    }
                    DB::table('ad_stat_dedupe')->insertOrIgnore($rows);
                    $uniqueIds = DB::table('ad_stat_dedupe')->whereIn('ad_id', $uniqFresh)
                        ->where('kind', self::KIND_VIEW)->where('visitor_hash', $hash)->where('bucket', $day)
                        ->pluck('ad_id')->all();
                }
            }

            $this->bumpCounters($inserted, $uniqueIds, $kind);
        } catch (Throwable $e) {
            Log::warning('stats beacon failed', ['error' => $e->getMessage()]); // N §5.2.12
        }
    }

    /** The ONE aggregate query for the request's counters (N-T10) — the
     * increments are RELATIVE (N §5.2.10: col = col + VALUES(col)), so two
     * requests never overwrite each other's counts. */
    /**
     * @param  list<int>  $counterIds
     * @param  list<int>  $uniqueIds
     */
    private function bumpCounters(array $counterIds, array $uniqueIds, int $kind): void
    {
        if ($counterIds === []) {
            return;
        }
        $today = TehranClock::now()->toDateString();
        $now = now('UTC')->toDateTimeString('microseconds');

        $tuples = [];
        $bindings = [];
        foreach ($counterIds as $id) {
            $impressions = $kind === self::KIND_IMPRESSION ? 1 : 0;
            $views = $kind === self::KIND_VIEW ? 1 : 0;
            $uniqueViews = ($kind === self::KIND_VIEW && in_array((int) $id, $uniqueIds, true)) ? 1 : 0;
            $tuples[] = '(?, ?, ?, ?, ?, 0, 0, ?)';
            $bindings = array_merge($bindings, [(int) $id, $today, $impressions, $views, $uniqueViews, $now]);
        }

        $driver = (string) DB::connection()->getDriverName();
        $table = 'ad_daily_stats';
        if ($driver === 'mysql') {
            $sql = "insert into {$table} (ad_id, stat_date, impressions, views, unique_views, phone_reveals, unique_phone_reveals, updated_at) values "
                .implode(', ', $tuples)
                .' on duplicate key update impressions = impressions + values(impressions), views = views + values(views),'
                .' unique_views = unique_views + values(unique_views), updated_at = values(updated_at)';
        } else {
            $sql = "insert into {$table} (ad_id, stat_date, impressions, views, unique_views, phone_reveals, unique_phone_reveals, updated_at) values "
                .implode(', ', $tuples)
                .' on conflict (ad_id, stat_date) do update set'
                .' impressions = impressions + excluded.impressions,'
                .' views = views + excluded.views,'
                .' unique_views = unique_views + excluded.unique_views,'
                .' updated_at = excluded.updated_at';
        }
        DB::statement($sql, $bindings);
    }

    /** N §6.2.6 — phone reveals: total per call, unique per Tehran day. */
    public function recordPhoneReveal(int $adId, Request $request, bool $count): void
    {
        if (! $count) {
            return; // the owner/admin view — never counted (N-T17)
        }
        $hash = VisitorHash::from($request);
        $day = VisitorHash::dayBucket();
        try {
            $fresh = DB::table('ad_stat_dedupe')->insertOrIgnore([
                'ad_id' => $adId,
                'kind' => self::KIND_PHONE,
                'visitor_hash' => $hash,
                'bucket' => $day,
                'created_at' => now('UTC'),
            ]);
            $unique = $fresh > 0 ? 1 : 0;
            DB::table('ad_daily_stats')->upsert([[
                'ad_id' => $adId,
                'stat_date' => TehranClock::now()->toDateString(),
                'impressions' => 0,
                'views' => 0,
                'phone_reveals' => 1,
                'unique_views' => 0,
                'unique_phone_reveals' => $unique,
                'updated_at' => now('UTC'),
            ]], ['ad_id', 'stat_date'], ['phone_reveals', 'unique_phone_reveals', 'updated_at']);
        } catch (Throwable $e) {
            Log::warning('phone reveal stat failed', ['error' => $e->getMessage()]);
        }
    }
}
