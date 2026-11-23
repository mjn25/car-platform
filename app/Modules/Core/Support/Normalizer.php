<?php

namespace App\Modules\Core\Support;

/**
 * همه متدها خالص‌اند. نویسه‌های فارسی/عربی با escape یونیکد نوشته شده‌اند.
 * توجه: letters() فقط برای جستجو/مقایسه است؛ خروجی آن نباید به کاربر نمایش داده شود.
 */
final class Normalizer
{
    public static function digits(string $s): string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            for ($i = 0; $i <= 9; $i++) {
                $map[mb_chr(0x06F0 + $i)] = (string) $i; // فارسی
                $map[mb_chr(0x0660 + $i)] = (string) $i; // عربی
            }
        }

        return strtr($s, $map);
    }

    public static function letters(string $s): string
    {
        $s = strtr($s, [
            "\u{064A}" => "\u{06CC}", // ي -> ی
            "\u{0643}" => "\u{06A9}", // ك -> ک
            "\u{06C0}" => "\u{0647}", // ۀ -> ه
            "\u{0640}" => '',         // کشیده
        ]);

        return (string) preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $s);
    }

    public static function whitespace(string $s): string
    {
        $s = (string) preg_replace('/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $s);
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        $s = (string) preg_replace('/[ \t\x0B\f]+/', ' ', $s);
        $s = (string) preg_replace('/ ?\n ?/', "\n", $s);
        $s = (string) preg_replace('/\n{4,}/', "\n\n\n", $s); // حداکثر ۲ خط خالی

        return trim($s);
    }

    public static function phone(string $s): ?string
    {
        return Phone::normalize($s);
    }

    public static function number(string $s): ?int
    {
        $s = self::digits($s);
        $s = (string) preg_replace('/[,\x{066C}\x{060C}\s\x{00A0}]/u', '', $s);

        if (! preg_match('/^[0-9]+$/', $s)) {
            return null;
        }

        // سرریز int را null می‌کنیم
        return strlen(ltrim($s, '0')) > 18 ? null : (int) $s;
    }

    public static function searchKey(string $s): string
    {
        $s = self::whitespace(self::letters(self::digits($s)));
        $s = str_replace("\u{200C}", '', $s);

        return mb_strtolower($s);
    }

    /** Latin digits -> Persian digits (display only, e.g. generated ad titles). */
    public static function faDigits(string $s): string
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            for ($i = 0; $i <= 9; $i++) {
                $map[(string) $i] = mb_chr(0x06F0 + $i); // فارسی
            }
        }

        return strtr($s, $map);
    }
}
