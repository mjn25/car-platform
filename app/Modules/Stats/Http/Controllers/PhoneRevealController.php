<?php

namespace App\Modules\Stats\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Stats\Support\AdStatsRecorder;
use App\Modules\Stats\Support\VisitorHash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * N §6 — POST /ads/{ad}/phone: the ONLY place a contact phone leaves the
 * server. Guests allowed with tight rate ceilings (N §6.2.2, the doc's own
 * recommendation); the scrape pattern blocks one hour; the numbers never
 * appear in HTML/JSON lists (N §6.1) and no "who saw the phone" list is
 * ever kept (N §6.2.8).
 */
final class PhoneRevealController extends Controller
{
    public function __invoke(Request $request, int $ad, AdStatsRecorder $recorder): JsonResponse
    {
        $adRow = DB::table('ads')->where('id', $ad)->whereNull('deleted_at')->first();
        if ($adRow === null) {
            abort(404); // §13.1: existence is not disclosed
        }
        if ((string) $adRow->status !== 'active') {
            abort(410); // N-T13
        }

        $hash = VisitorHash::from($request);
        $ip = (string) $request->ip();

        // the scrape-pattern block from a previous hour, if any
        if (Cache::has('phone-block:'.$hash) || Cache::has('phone-block-ip:'.$ip)) {
            $this->logBlocked((int) $adRow->id, 'scrape_pattern');

            abort(429, __('stats.phone_limited'));
        }

        // the visitor ceiling per hour (N §6.2.3) — per REQUEST, via the rate limiter
        $visitorMax = max(1, (int) Settings::get('stats.phone_reveal.max_per_visitor_per_hour'));
        if (RateLimiter::tooManyAttempts('phone-visitor:'.$hash, $visitorMax)) {
            $this->logBlocked((int) $adRow->id, 'rate_visitor');

            abort(429, __('stats.phone_limited'));
        }
        RateLimiter::hit('phone-visitor:'.$hash);

        // the IP ceiling per day (the RateLimiter also hard-throttles the route)
        $ipMax = max(10, (int) Settings::get('stats.phone_reveal.max_per_ip_per_day'));
        if (RateLimiter::tooManyAttempts('phone-ip:'.$ip, $ipMax)) {
            $this->logBlocked((int) $adRow->id, 'rate_ip');

            abort(429, __('stats.phone_limited'));
        }
        RateLimiter::hit('phone-ip:'.$ip);

        // the scrape pattern: too many DISTINCT ads in one hour → 1h block (N-T15);
        // the daily dedupe row per (ad, hash) makes the DISTINCT count exact
        $distinctMax = max(3, (int) Settings::get('stats.phone_reveal.max_distinct_ads_per_hour'));
        $visitorWindow = now('UTC')->subHour();
        $distinct = DB::table('ad_stat_dedupe')->where('kind', AdStatsRecorder::KIND_PHONE)
            ->where('visitor_hash', $hash)->where('created_at', '>', $visitorWindow)
            ->distinct('ad_id')->count('ad_id');
        if ($distinct >= $distinctMax) {
            Cache::put('phone-block:'.$hash, true, now()->addHour());
            Cache::put('phone-block-ip:'.$ip, true, now()->addHour());
            $this->logBlocked((int) $adRow->id, 'scrape_pattern');

            abort(429, __('stats.phone_limited'));
        }

        $isOwner = $request->user() !== null && (int) $adRow->user_id === (int) $request->user()->id;
        $recorder->recordPhoneReveal((int) $adRow->id, $request, ! $isOwner); // N-T17

        return response()
            ->json(['phone' => (string) $adRow->contact_phone])
            ->header('Cache-Control', 'no-store');
    }

    private function logBlocked(int $adId, string $reason): void
    {
        AuditLogger::record('phone_reveal.blocked', meta: ['ad_id' => $adId, 'reason' => $reason]);
    }
}
