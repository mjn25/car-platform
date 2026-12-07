<?php

namespace App\Modules\Stats;

use App\Modules\Core\Contracts\AdStatsDirectory;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Stats\Console\PurgeDedupeCommand;
use App\Modules\Stats\Support\StatsDirectoryService;
use App\Modules\Stats\Support\VisitorHash;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Module N provider — binds the real stats directory over the Core null
 * (E's purge and any future reader reach the counters ONLY through the
 * contract) and registers the two doc'd rate limiters.
 */
final class StatsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AdStatsDirectory::class, StatsDirectoryService::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PurgeDedupeCommand::class]);
        }
        // N §12 — the named limiters the two routes reference
        RateLimiter::for('stats-beacon', static function (Request $request): array {
            $hash = VisitorHash::from($request);
            $max = max(30, (int) Settings::get('stats.beacon.max_per_hour'));

            return [Limit::perHour($max)->by($hash.'|'.$request->ip())];
        });
        RateLimiter::for('phone-reveal', static function (Request $request): array {
            $hash = VisitorHash::from($request);
            $max = max(10, (int) Settings::get('stats.phone_reveal.max_per_ip_per_day'));

            return [Limit::perDay($max)->by($hash.'|'.$request->ip())];
        });
    }
}
