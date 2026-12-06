<?php

namespace App\Modules\Core\Contracts;

/**
 * E §11.3 — the stats directory of the N module, reached ONLY through this
 * contract so the ad purge can remove an ad's counters without Ads knowing
 * about N. The null implementation is bound in CoreServiceProvider until
 * the N module replaces it.
 */
interface AdStatsDirectory
{
    /** Remove every stat row of the given ad (called inside the purge transaction). */
    public function purgeForAd(int $adId): void;

    /**
     * N1: the display counters of one ad (impressions, views, phone reveals).
     *
     * @return array<string, int>
     */
    public function countersForAd(int $adId): array;
}
