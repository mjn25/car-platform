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
        // A §۴.۶/§۶.۲: تشخیص نقش مالک — پیش‌فرض fail-closed؛
        // بخش C پیاده‌سازی واقعی (spatie/permission + Re-auth) را bind می‌کند.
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
