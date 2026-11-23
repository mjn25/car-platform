<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Support\Sms\LogSmsDriver;
use App\Modules\Identity\Support\Sms\SmsDriver;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Real SMS provider arrives later (B §6.B1); the log driver must
        // never serve production traffic (it refuses to send there).
        $this->app->singleton(SmsDriver::class, LogSmsDriver::class);
    }

    public function boot(): void {}
}
