<?php

namespace App\Modules\Packages;

use App\Modules\Packages\Console\AutoBumpCommand;
use App\Modules\Packages\Console\EntitlementsTickCommand;
use App\Modules\Packages\Console\OrdersExpireCommand;
use App\Modules\Packages\Console\ReconcilePaymentsCommand;
use App\Modules\Packages\Console\SubscriptionsTickCommand;
use App\Modules\Packages\Contracts\LimitResolver;
use App\Modules\Packages\Contracts\PayGateway;
use App\Modules\Packages\Contracts\SubscriptionQuery;
use App\Modules\Packages\Support\FakeGateway;
use App\Modules\Packages\Support\PlanLimitResolver;
use App\Modules\Packages\Support\SubscriptionQueryService;
use Illuminate\Support\ServiceProvider;

/**
 * Module M provider — binds the ceiling resolver (M §7.1) and the gateway
 * seam (a REAL gateway replaces the fake only once e-Namad/Shaparak is live;
 * the fake can never receive money — keep it untranslated as a name).
 * F and the panels reach the plan data ONLY through these contracts.
 */
final class PackagesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SubscriptionQuery::class, SubscriptionQueryService::class);
        $this->app->bind(LimitResolver::class, PlanLimitResolver::class);
        $this->app->bind(PayGateway::class, FakeGateway::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ReconcilePaymentsCommand::class,
                OrdersExpireCommand::class,
                EntitlementsTickCommand::class,
                AutoBumpCommand::class,
                SubscriptionsTickCommand::class,
            ]);
        }
    }
}
