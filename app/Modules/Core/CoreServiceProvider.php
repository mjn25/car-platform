<?php

namespace App\Modules\Core;

use App\Modules\Core\Console\PruneAuditCommand;
use App\Modules\Core\Console\ReplayAuditCommand;
use App\Modules\Core\Console\VerifyAuditChainCommand;
use App\Modules\Core\Support\AdminPrivilege;
use App\Modules\Core\Support\NullAdminPrivilege;
use App\Modules\Core\Support\RequestContext;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RequestContext::class);

        // Until module C provides the real owner-role check, sensitive
        // operations fail closed (A §4.6).
        $this->app->singleton(AdminPrivilege::class, NullAdminPrivilege::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                VerifyAuditChainCommand::class,
                ReplayAuditCommand::class,
                PruneAuditCommand::class,
            ]);
        }
    }
}
