<?php

namespace Tests\Unit\Core;

use App\Modules\Core\Support\Normalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NormalizerTest extends TestCase
{
    public function test_digits_converts_persian_and_arabic(): void
    {
        $this->assertSame('0123456789', Normalizer::digits('۰۱۲۳۴۵۶۷۸۹'));
        $this->assertSame('0123456789', Normalizer::digits('٠١٢٣٤٥٦٧٨٩'));
        $this->assertSame('ab12c', Normalizer::digits('ab۱۲c'));
    }

    // A-T20
    public function test_letters_unifies_arabic_variants(): void
    {
        $this->assertSame("\u{06A9}\u{06CC}\u{0627}\u{0646}", Normalizer::letters("\u{0643}\u{064A}\u{0627}\u{0646}"));
    }

    public function test_letters_converts_heh_with_yeh_above(): void
    {
        $this->assertSame("\u{0647}", Normalizer::letters("\u{06C0}"));
    }

    public function test_letters_removes_tatweel_and_direction_marks(): void
    {
        $this->assertSame('سلام', Normalizer::letters("س\u{0640}\u{0640}لام"));
        $this->assertSame('ab', Normalizer::letters("a\u{200E}\u{200F}\u{202A}\u{202E}\u{2066}\u{2069}b"));
    }

    public function test_letters_keeps_zwnj(): void
    {
        $this->assertSame("می\u{200C}روم", Normalizer::letters("می\u{200C}روم"));
    }

    public function test_whitespace_converts_nonstandard_spaces_and_trims(): void
    {
        $this->assertSame('a b', Normalizer::whitespace("  a\u{00A0}\u{2003} \t b  "));
    }

    public function test_whitespace_limits_blank_lines_to_two(): void
    {
        $this->assertSame("a\n\n\nb", Normalizer::whitespace("a\n\n\n\n\n\nb"));
        $this->assertSame("a\n\nb", Normalizer::whitespace("a\n\nb"));
    }

    // A-T19
    #[DataProvider('numberProvider')]
    public function test_number(string $input, ?int $expected): void
    {
        $this->assertSame($expected, Normalizer::number($input));
    }

    public static function numberProvider(): array
    {
        return [
            'persian with arabic separators' => ['۱٬۲۵۰٬۰۰۰ ', 1250000],
            'ascii commas'                   => ['1,250,000', 1250000],
            'persian comma'                  => ['۱،۲۵۰،۰۰۰', 1250000],
            'with spaces'                    => ['1 250 000', 1250000],
            'plain'                          => ['500', 500],
            'letters inside'                 => ['12a', null],
            'empty'                          => ['', null],
            'only separators'                => [',,', null],
            'text'                           => ['abc', null],
        ];
    }

    public function test_search_key_combines_all_rules(): void
    {
        $this->assertSame('پژو 206', Normalizer::searchKey("  پ\u{0698}و\u{00A0}۲۰۶ "));
        $this->assertSame('میروم', Normalizer::searchKey("می\u{200C}روم"));
        $this->assertSame('bmw x5', Normalizer::searchKey('BMW  X5'));
        $this->assertSame("\u{06A9}\u{06CC}\u{0627}\u{0646}", Normalizer::searchKey("\u{0643}\u{064A}\u{0627}\u{0646}"));
    }
}