<?php

namespace App\Modules\Packages;

use App\Modules\Packages\Contracts\LimitResolver;
use App\Modules\Packages\Contracts\SubscriptionQuery;
use App\Modules\Packages\Support\PlanLimitResolver;
use App\Modules\Packages\Support\SubscriptionQueryService;
use Illuminate\Support\ServiceProvider;

/**
 * Module M provider — binds the ceiling resolver (M §7.1). F and the
 * panels reach the plan data ONLY through these contracts.
 */
final class PackagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SubscriptionQuery::class, SubscriptionQueryService::class);
        $this->app->bind(LimitResolver::class, PlanLimitResolver::class);
    }
}
