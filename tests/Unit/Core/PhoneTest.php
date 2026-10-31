<?php

namespace Tests\Unit\Core;

use App\Modules\Core\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    // A-T18: جدول بند ۳.۱ عیناً
    #[DataProvider('normalizeProvider')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, Phone::normalize($input));
    }

    public static function normalizeProvider(): array
    {
        return [
            'persian digits'        => ['۰۹۱۲۳۴۵۶۷۸۹', '09123456789'],
            'plus 98 with spaces'   => ['+98 912 345 6789', '09123456789'],
            '0098 with dashes'      => ['0098-912-345-6789', '09123456789'],
            'without leading zero'  => ['9123456789', '09123456789'],
            '98 with parentheses'   => ['98(912)3456789', '09123456789'],
            'landline'              => ['021-12345678', null],
            'ten digits'            => ['0912345678', null],
            'twelve digits'         => ['091234567890', null],
            'letters'               => ['abc', null],
            // موارد اضافه
            'already normal'        => ['09123456789', '09123456789'],
            'plus 98 compact'       => ['+989123456789', '09123456789'],
            'zwnj and direction'    => ["\u{200C}\u{200E}0912 345.6789", '09123456789'],
            'empty'                 => ['', null],
            'not mobile prefix'     => ['08123456789', null],
        ];
    }

    public function test_mask(): void
    {
        $this->assertSame('0912***6789', Phone::mask('09123456789'));
    }

    public function test_hash_is_deterministic_hex_and_hides_phone(): void
    {
        config(['security.phone_pepper' => 'pepper-one']);

        $h = Phone::hash('09123456789');

        $this->assertSame($h, Phone::hash('09123456789'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $h);
        $this->assertStringNotContainsString('09123456789', $h);
        $this->assertNotSame($h, Phone::hash('09123456780'));
    }

    public function test_hash_depends_on_pepper(): void
    {
        config(['security.phone_pepper' => 'pepper-one']);
        $a = Phone::hash('09123456789');

        config(['security.phone_pepper' => 'pepper-two']);
        $b = Phone::hash('09123456789');

        $this->assertNotSame($a, $b);
    }

    public function test_hash_without_pepper_fails_in_production(): void
    {
        config(['security.phone_pepper' => '']);
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        Phone::hash('09123456789');
    }
}