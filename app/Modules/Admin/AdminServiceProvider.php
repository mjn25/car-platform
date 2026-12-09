<?php

namespace App\Modules\Admin;

use App\Modules\Admin\Support\OwnerPrivilege;
use App\Modules\Core\Support\AdminPrivilege;
use Illuminate\Support\ServiceProvider;

/**
 * Module C provider. Registered after CoreServiceProvider, so the real
 * owner-role detection replaces the fail-closed default of module A.
 */
final class AdminServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A §4.6: module C provides the real owner-role check
        $this->app->singleton(AdminPrivilege::class, OwnerPrivilege::class);
    }

    public function boot(): void
    {
        //
    }
}
