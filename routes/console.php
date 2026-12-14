<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// A §۱۰: زمان‌بندی بخش Core — Cron هاست فقط یک خط: * * * * * php artisan schedule:run
// هر دستور سقف زمان دارد و اجرای دوباره‌اش نتیجه تکراری نمی‌سازد (ایدمپوتنت).

Schedule::command('audit:verify')
    ->dailyAt('03:30')
    ->timezone('Asia/Tehran')
    ->withoutOverlapping();

Schedule::command('audit:replay')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('audit:prune')
    ->monthlyOn(1, '04:00')
    ->timezone('Asia/Tehran')
    ->withoutOverlapping();

// ---- E §12: the ad lifecycle ----
Schedule::command('ads:expire')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('ads:cleanup-drafts')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('ads:pending-sla-report')
    ->dailyAt('08:30')
    ->timezone('Asia/Tehran')
    ->withoutOverlapping();

Schedule::command('ads:purge-images')
    ->dailyAt('04:30')
    ->timezone('Asia/Tehran')
    ->withoutOverlapping();

Schedule::command('ads:sweep-orphans')
    ->weeklyOn(6, '05:00')
    ->timezone('Asia/Tehran')
    ->withoutOverlapping();

// ---- M §12: payments, entitlements and subscriptions ----
Schedule::command('payments:reconcile')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('orders:expire')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('entitlements:tick')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('ads:auto-bump')
    ->daily()
    ->timezone('Asia/Tehran')
    ->withoutOverlapping(); // the command itself guards the features.auto_bump_hour

Schedule::command('subscriptions:tick')
    ->hourly()
    ->withoutOverlapping();

// ---- P (blog): the scheduled publishing (US-C-27) ----
Schedule::command('blog:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping();

// ---- N §11: the dedupe ledger ----
Schedule::command('stats:purge-dedupe')
    ->hourly()
    ->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
