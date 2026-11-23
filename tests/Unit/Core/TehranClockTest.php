<?php

namespace Tests\Unit\Core;

use App\Modules\Core\Support\TehranClock;
use Carbon\Carbon;
use Tests\TestCase;

class TehranClockTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_now_is_in_tehran_timezone(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-07-01 12:00:00', 'UTC'));

        $now = TehranClock::now();

        $this->assertSame('Asia/Tehran', $now->timezoneName);
        $this->assertSame('15:30', $now->format('H:i')); // +03:30 بدون ساعت تابستانی
    }

    public function test_start_of_day_uses_tehran_calendar_day(): void
    {
        // 21:00 UTC = 00:30 تهران، روز بعد
        Carbon::setTestNow(Carbon::parse('2025-07-01 21:00:00', 'UTC'));

        $start = TehranClock::startOfDay();

        $this->assertSame('2025-07-02 00:00:00', $start->format('Y-m-d H:i:s'));
        $this->assertSame('2025-07-01 20:30:00', $start->copy()->utc()->format('Y-m-d H:i:s'));
    }

    public function test_end_of_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-07-01 21:00:00', 'UTC'));

        $end = TehranClock::endOfDay();

        $this->assertSame('2025-07-02 23:59:59', $end->format('Y-m-d H:i:s'));
    }

    public function test_no_daylight_saving_in_summer_and_winter(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-01-10 00:00:00', 'UTC'));
        $this->assertSame('+03:30', TehranClock::now()->format('P'));

        Carbon::setTestNow(Carbon::parse('2025-07-10 00:00:00', 'UTC'));
        $this->assertSame('+03:30', TehranClock::now()->format('P'));
    }

    public function test_start_of_day_accepts_explicit_moment(): void
    {
        $start = TehranClock::startOfDay(Carbon::parse('2025-03-20 20:30:00', 'UTC')); // = 1404/01/01 00:00 تهران

        $this->assertSame('2025-03-21 00:00:00', $start->format('Y-m-d H:i:s'));
    }

    public function test_to_jalali(): void
    {
        // نوروز ۱۴۰۴
        $this->assertSame('1404/01/01', TehranClock::toJalali(Carbon::parse('2025-03-20 20:30:00', 'UTC')));
        // همان لحظه‌ی UTC قبل از نیمه‌شب تهران هنوز روز قبل است
        $this->assertSame('1403/12/30', TehranClock::toJalali(Carbon::parse('2025-03-20 20:29:59', 'UTC')));
    }
}
