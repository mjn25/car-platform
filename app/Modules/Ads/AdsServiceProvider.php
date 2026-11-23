<?php

namespace App\Modules\Ads;

use App\Modules\Ads\Contracts\AdCounter;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Support\AdCounterService;
use App\Modules\Ads\Support\NullModerationGate;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/**
 * Module E provider. The ModerationGate (module F) is bound from config; a
 * missing gate falls back to NullModerationGate ONLY in local/testing — in
 * production this provider REFUSES to boot without F (E-T50).
 */
final class AdsServiceProvider extends ServiceProvider
{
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
    }

    public function boot(): void
    {
        //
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
