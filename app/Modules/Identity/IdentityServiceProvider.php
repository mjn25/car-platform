<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Support\Sms\LogSmsDriver;
use App\Modules\Identity\Support\Sms\SmsDriver;
use App\Modules\Identity\Support\UserDirectoryService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Real SMS provider arrives later (B §6.B1); the log driver must
        // never serve production traffic (it refuses to send there).
        $this->app->singleton(SmsDriver::class, LogSmsDriver::class);

        // B §3: the public cross-module contract over end-user accounts.
        $this->app->bind(UserDirectory::class, UserDirectoryService::class);
    }

    public function boot(): void
    {
        // B §5: coarse HTTP throttle; fine caps and locks live in OtpService.
        RateLimiter::for('otp-send', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('otp-verify', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
