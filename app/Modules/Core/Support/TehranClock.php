<?php

namespace App\Modules\Core\Support;

use Carbon\CarbonImmutable;
use Morilog\Jalali\Jalalian;

/**
 * A §۲ (زمان): منطق «روز تقویمی تهران» فقط از این کلاس.
 * ذخیره در UTC؛ نمایش Asia/Tehran و شمسی فقط در لایه نمایش.
 */
final class TehranClock
{
    public const TIMEZONE = 'Asia/Tehran';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE);
    }

    /** ابتدای روز تقویمی تهران (برای سقف‌های روزانه). */
    public static function startOfDay(?CarbonImmutable $date = null): CarbonImmutable
    {
        return ($date ?? self::now())->tz(self::TIMEZONE)->startOfDay();
    }

    /** انتهای روز تقویمی تهران. */
    public static function endOfDay(?CarbonImmutable $date = null): CarbonImmutable
    {
        return ($date ?? self::now())->tz(self::TIMEZONE)->endOfDay();
    }

    /** تبدیل به تقویم شمسی (فقط نمایش). */
    public static function toJalali(CarbonImmutable $date): Jalalian
    {
        return Jalalian::fromCarbon($date->tz(self::TIMEZONE)->toMutable());
    }
}
