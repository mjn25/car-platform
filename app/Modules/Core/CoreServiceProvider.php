<?php

namespace App\Modules\Core;

use App\Modules\Core\Support\RequestContext;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RequestContext::class);
    }
}