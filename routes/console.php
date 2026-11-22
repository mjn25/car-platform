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

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
