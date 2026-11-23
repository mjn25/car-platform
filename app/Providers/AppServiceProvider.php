<?php

namespace App\Providers;

use App\Modules\Core\Support\AdminPrivilege;
use App\Modules\Core\Support\NullAdminPrivilege;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // A §4.6/§6.2: owner-role detection — fail-closed by default;
        // module C binds the real implementation (spatie/permission + Re-auth).
        $this->app->bind(AdminPrivilege::class, NullAdminPrivilege::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
