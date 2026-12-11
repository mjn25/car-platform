<?php

namespace App\Providers;

use App\View\Components\DsIcon;
use Illuminate\Support\Facades\Blade;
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
        // The design-system icon renderer owns <x-icon> (DS §7). Under the
        // Laravel 13 vendor, blade-ui-kit/blade-icons (transitive via
        // filament) registers its own 'icon' class alias which would shadow
        // the anonymous component with SvgNotFound; the app provider boots
        // after every package, so this registration wins deterministically.
        Blade::component(DsIcon::class, 'icon');
    }
}
