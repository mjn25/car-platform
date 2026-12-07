<?php

namespace App\Modules\Core\Support\Numbers;

/**
 * Persian display of numbers: Latin digits to Persian digits plus the
 * thousand separator. UI-side only — storage and the tests of the
 * business logic stay Latin. (Digits are rendered, never stored.)
 */
final class FaDigits
{
    private function __construct() {}

    /** @return array<int|string, string> latin digit => Persian digit (U+06F0..U+06F9) */
    private static function map(): array
    {
        $map = [];
        foreach (range(0, 9) as $digit) {
            $map[(string) $digit] = mb_chr(0x6F0 + $digit);
        }

        return $map;
    }

    public static function format(int|float|string $value): string
    {
        return strtr(number_format((float) $value), self::map());
    }

    public static function plain(int|string $value): string
    {
        return strtr((string) $value, self::map());
    }
}
