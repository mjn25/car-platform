<?php

namespace App\Modules\Ads;

use App\Modules\Ads\Contracts\AdCounter;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Support\AdCounterService;
use App\Modules\Ads\Support\ImageCapabilities;
use App\Modules\Ads\Support\ImageEnvironmentChecker;
use App\Modules\Ads\Support\NullModerationGate;
use App\Modules\Ads\Support\PhpResourceLimits;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Module E provider. The ModerationGate (module F) is bound from config; a
 * missing gate falls back to NullModerationGate ONLY in local/testing — in
 * production this provider REFUSES to boot without F (E-T50).
 */
final class AdsServiceProvider extends ServiceProvider
{
    /** E §13.1: picture uploads per hour and owner. */
    private const UPLOADS_PER_HOUR = 30;

    public function register(): void
    {
        $this->app->singleton(AdCounter::class, AdCounterService::class);

        $gateClass = self::gateClassFor(
            config('ads.moderation_gate'),
            $this->app->environment()
        );
        if ($gateClass === null) {
            throw new RuntimeException('No ModerationGate available: module F is missing — public launch is forbidden (E §3, E-T50).');
        }
        $this->app->bind(ModerationGate::class, $gateClass);

        // E §9.1/§9.3: what this PHP build can do with pictures, asked once per process
        $this->app->singleton(ImageCapabilities::class, static fn (): ImageCapabilities => ImageCapabilities::detect());

        // E §9.3: the questions behind ads:check-env, asked against the real host
        $this->app->scoped(ImageEnvironmentChecker::class, static function (Application $app): ImageEnvironmentChecker {
            return new ImageEnvironmentChecker(
                $app->make(ImageCapabilities::class),
                PhpResourceLimits::fromIni(),
            );
        });
    }

    public function boot(): void
    {
        // E §13.1: the upload route is throttled per owner (SEC-T45). A
        // request without a signed-in user (never, behind auth) counts by IP.
        RateLimiter::for('ads-upload', static function (Request $request): Limit {
            $owner = $request->user();

            return Limit::perHour(self::UPLOADS_PER_HOUR)
                ->by($owner !== null ? sprintf('u:%s', $owner->getAuthIdentifier()) : (string) $request->ip());
        });
    }

    /** @internal testable binding decision (E-T50). */
    public static function gateClassFor(mixed $configured, string $environment): ?string
    {
        if (is_string($configured) && $configured !== '' && class_exists($configured)) {
            return $configured;
        }

        if (in_array($environment, ['local', 'testing'], true)) {
            return NullModerationGate::class;
        }

        return null;
    }
}
