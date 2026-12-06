<?php

namespace App\Modules\Core\Support\Stats;

use App\Modules\Core\Contracts\AdStatsDirectory;

/**
 * The N-module stats are not built yet: a no-op directory. When the N
 * module ships it binds its real implementation over this one and the
 * purge contract starts deleting the counters.
 */
final class NullAdStatsDirectory implements AdStatsDirectory
{
    public function purgeForAd(int $adId): void {}

    public function countersForAd(int $adId): array
    {
        return ['impressions' => 0, 'views' => 0, 'phone_reveals' => 0];
    }
}
