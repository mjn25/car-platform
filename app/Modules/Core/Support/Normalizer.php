<?php

namespace App\Modules\Core\Support;

/**
 * A §۳: ابزارهای نرمال‌سازی متن فارسی.
 * همه ورودی‌های متنی کاربر قبل از اعتبارسنجی نرمال می‌شوند.
 */
final class Normalizer
{
    /** ارقام فارسی و عربی → 0-9 */
    public static function digits(string $value): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace(array_merge($persian, $arabic), array_merge($latin, $latin), $value);
    }

    /** A-T20: یکسان‌سازی حروف، حذف کشیده و علامت‌های جهت (فقط جستجو/مقایسه). */
    public static function letters(string $value): string
    {
        $value = strtr($value, ['ي' => 'ی', 'ك' => 'ک', 'ۀ' => 'ه']);

        // کشیده (U+0640) و علامت‌های جهت: U+200E, U+200F, U+202A–U+202E, U+2066–U+2069
        return preg_replace('/[\x{0640}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $value) ?? '';
    }

    /** فاصله‌های غیراستاندارد → فاصله معمولی، فشرده‌سازی، حداکثر ۲ خط خالی. */
    public static function whitespace(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        // همه انواع فاصله (فاصله‌های یونیکد) → فاصله معمولی
        $value = preg_replace('/[\p{Zs}\x{000B}\x{000C}]/u', ' ', $value) ?? '';

        // فشرده‌سازی فاصله‌های پشت‌سرهم
        $value = preg_replace('/ {2,}/u', ' ', $value) ?? '';

        // حداکثر ۲ خط خالی متوالی
        $value = preg_replace('/\n{3,}/', "\n\n", $value) ?? '';

        return trim($value);
    }

    /** بند ۳.۱ → در کلاس Phone پیاده‌سازی شده است. */
    public static function phone(string $value): ?string
    {
        return Phone::normalize($value);
    }

    /** A-T19: حذف جداکننده‌ها و ارقام فارسی؛ مقدار غیرعددی → null. */
    public static function number(?string $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/[,\x{066C}\x{060C}\s]/u', '', self::digits($value)) ?? '';

        if ($clean === '' || ! preg_match('/^\d+$/', $clean)) {
            return null;
        }

        return (int) $clean;
    }

    /** برای تشخیص تکراری/ممنوعه: digits+letters+whitespace، حذف نیم‌فاصله، lower-case لاتین. */
    public static function searchKey(string $value): string
    {
        $value = self::digits($value);
        $value = self::letters($value);
        $value = self::whitespace($value);

        // نیم‌فاصله ZWNJ (و ZWJ)
        $value = str_replace(["\u{200C}", "\u{200D}"], '', $value);

        return mb_strtolower($value, 'UTF-8');
    }
}
