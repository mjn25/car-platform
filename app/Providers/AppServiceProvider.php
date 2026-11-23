<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Owner-role detection is bound by CoreServiceProvider (A §4.6 → C).
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
