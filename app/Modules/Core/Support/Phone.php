<?php

namespace App\Modules\Core\Support;

/**
 * A §۳.۱ / §۷: نرمال‌سازی، ماسک و هش شماره موبایل ایران.
 */
final class Phone
{
    /** الگوریتم بند ۳.۱ به ترتیب؛ نامعتبر → null. */
    public static function normalize(string $value): ?string
    {
        $hasPlus = str_starts_with(ltrim($value), '+');

        $value = Normalizer::digits($value);
        // همه نویسه‌های غیررقمی حذف می‌شوند (فاصله، خط تیره، نقطه، پرانتز، ZWNJ، علامت جهت، +).
        $value = preg_replace('/[^0-9]/', '', $value) ?? '';

        // ۲. +98 یا 0098 → حذف و افزودن 0
        if ($hasPlus && str_starts_with($value, '98')) {
            $value = '0'.substr($value, 2);
        } elseif (str_starts_with($value, '0098')) {
            $value = '0'.substr($value, 4);
        }
        // ۳. 98 با طول ۱۲ → 0 + باقی
        elseif (str_starts_with($value, '98') && mb_strlen($value) === 12) {
            $value = '0'.substr($value, 2);
        }
        // ۴. 9 با طول ۱۰ → 0 ابتدا
        elseif (str_starts_with($value, '9') && mb_strlen($value) === 10) {
            $value = '0'.$value;
        }

        // ۵. اعتبارسنجی نهایی
        if (! preg_match('/^09[0-9]{9}$/', $value)) {
            return null;
        }

        return $value;
    }

    /** ماسک نمایش: 0912***6789 */
    public static function mask(string $phone): string
    {
        if (mb_strlen($phone) !== 11) {
            return str_repeat('*', mb_strlen($phone));
        }

        return mb_substr($phone, 0, 4).'***'.mb_substr($phone, -4);
    }

    /** هش HMAC برای لاگ‌ها (بدون ذخیره شماره کامل). */
    public static function hash(string $phone): string
    {
        $pepper = (string) config('core.peppers.phone_pepper');

        if ($pepper === '' && app()->environment(['production'])) {
            throw new \RuntimeException('PHONE_PEPPER must be set in production.');
        }

        return hash_hmac('sha256', $phone, $pepper);
    }
}
