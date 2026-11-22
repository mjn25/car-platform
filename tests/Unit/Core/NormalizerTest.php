<?php

namespace Tests\Unit\Core;

use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Phone;
use App\Modules\Core\Support\TehranClock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A §۳ / A-T18, A-T19, A-T20: نرمال‌سازی فارسی و شماره موبایل ایران.
 */
final class NormalizerTest extends TestCase
{
    /** A-T18: همه ردیف‌های جدول بند ۳.۱ (ورودی/خروجی دقیقاً همان). */
    public static function phoneTable(): array
    {
        return [
            ['۰۹۱۲۳۴۵۶۷۸۹', '09123456789'],
            ['+98 912 345 6789', '09123456789'],
            ['0098-912-345-6789', '09123456789'],
            ['9123456789', '09123456789'],
            ['98(912)3456789', '09123456789'],
            ['021-12345678', null],
            ['0912345678', null], // ۱۰ رقم
            ['091234567890', null], // ۱۲ رقم
            ['abc', null],
        ];
    }

    #[Test]
    #[DataProvider('phoneTable')]
    public function a_t18_phone_normalization_table(string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
        $this->assertSame($expected, Normalizer::phone($input));
    }

    #[Test]
    public function a_t18_digits_normalizes_persian_and_arabic_numerals(): void
    {
        $this->assertSame('09123456789', Normalizer::digits('۰۹۱۲۳۴۵۶۷۸۹'));
        $this->assertSame('09123456789', Normalizer::digits('٠٩١٢٣٤٥٦٧٨٩'));
        $this->assertSame('mixed 12 a', Normalizer::digits('mixed ۱۲ a'));
    }

    #[Test]
    public function a_t19_number_removes_separators_and_rejects_non_numeric(): void
    {
        $this->assertSame(1250000, Normalizer::number('۱٬۲۵۰٬۰۰۰ '));
        $this->assertSame(1250000, Normalizer::number('1,250,000'));
        $this->assertSame(1250000, Normalizer::number('۱۲۵۰۰۰۰'));
        $this->assertNull(Normalizer::number('12a'));
        $this->assertNull(Normalizer::number(''));
        $this->assertNull(Normalizer::number('abc'));
    }

    #[Test]
    public function a_t20_letters_unifies_persian_and_strips_direction_marks(): void
    {
        $this->assertSame('کیان', Normalizer::letters('كيان'));
        $this->assertSame('خانه', Normalizer::letters('خانۀ'));
        $this->assertSame('سلام', Normalizer::letters('سـلـام')); // حذف کشیده
        $this->assertSame('abc', Normalizer::letters("\u{200E}abc\u{202E}"));
    }

    #[Test]
    public function whitespace_collapses_and_trims(): void
    {
        $this->assertSame('سلام دنیا', Normalizer::whitespace(" سلام\u{00A0}\u{2003}دنیا  "));
        $this->assertSame("یک\n\nدو", Normalizer::whitespace("یک\n\n\n\nدو"));
        $this->assertSame("الف\n ب", Normalizer::whitespace("الف\n ب")); // خط جدید حفظ می‌شود
    }

    #[Test]
    public function search_key_removes_zwnj_and_lowercases_latin(): void
    {
        $this->assertSame('میخواهم', Normalizer::searchKey("می\u{200C}خواهم"));
        $this->assertSame('peugeot 206', Normalizer::searchKey('Peugeot ۲۰۶'));
    }

    #[Test]
    public function phone_mask_and_hash(): void
    {
        $this->assertSame('0912***6789', Phone::mask('09123456789'));

        $hash = Phone::hash('09123456789');
        $this->assertSame(64, mb_strlen($hash));
        // با تغییر pepper هش تغییر می‌کند
        config(['core.peppers.phone_pepper' => 'other-pepper']);
        $this->assertNotSame($hash, Phone::hash('09123456789'));
    }

    #[Test]
    public function tehran_clock_day_bounds_and_jalali(): void
    {
        $now = TehranClock::now();
        $this->assertSame('Asia/Tehran', $now->getTimezone()->getName());

        $start = TehranClock::startOfDay();
        $this->assertSame('00:00:00.000000', $start->format('H:i:s.u'));

        $end = TehranClock::endOfDay();
        $this->assertSame('23:59:59.999999', $end->format('H:i:s.u'));

        $jalali = TehranClock::toJalali($now);
        $this->assertMatchesRegularExpression('/^1[34]\d{2}$/', (string) $jalali->getYear());
    }
}
