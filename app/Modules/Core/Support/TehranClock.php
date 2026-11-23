<?php

namespace App\Modules\Core\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Morilog\Jalali\Jalalian;

final class TehranClock
{
    public const TZ = 'Asia/Tehran';

    public static function now(): Carbon
    {
        return Carbon::now(self::TZ);
    }

    public static function startOfDay(?CarbonInterface $at = null): Carbon
    {
        return self::at($at)->startOfDay();
    }

    public static function endOfDay(?CarbonInterface $at = null): Carbon
    {
        return self::at($at)->endOfDay();
    }

    /** Presentation layer only. Output like 1404/01/01. */
    public static function toJalali(CarbonInterface $at): string
    {
        return Jalalian::fromCarbon(self::at($at))->format('Y/m/d');
    }

    private static function at(?CarbonInterface $at): Carbon
    {
        return $at === null
            ? self::now()
            : Carbon::instance($at)->setTimezone(self::TZ);
    }
}
