<?php

namespace Tests\Unit;

use App\Modules\Core\Support\ProfileBg;
use PHPUnit\Framework\TestCase;

/**
 * DS-04 §19 — the profile color system: the palette is the single source,
 * badgeFill strips the hex8 alpha to the base-6 fill (near-white and
 * malformed values fall back to null = the theme colors), twoTone builds
 * the 225deg picker diagonal. DS-T31.
 */
class ProfileBgTest extends TestCase
{
    public function test_palette_has_the_eleven_reference_values(): void
    {
        $this->assertCount(11, ProfileBg::PALETTE);
        $this->assertSame('blue', ProfileBg::PALETTE['#3b82f60b']);
        $this->assertSame('gold', ProfileBg::PALETTE['#c49a350b']);
        $this->assertSame('white', ProfileBg::PALETTE['#ffffff0b']);
    }

    public function test_badge_fill_strips_to_the_base_six(): void
    {
        $this->assertSame('#3b82f6', ProfileBg::badgeFill('#3b82f60b'));
        $this->assertSame('#d92d2d', ProfileBg::badgeFill('#D92D2D0b')); // case-insensitive
        $this->assertSame('#202124', ProfileBg::badgeFill('#2021240b'));
    }

    public function test_badge_fill_falls_back_to_null(): void
    {
        $this->assertNull(ProfileBg::badgeFill(null));
        $this->assertNull(ProfileBg::badgeFill(''));
        $this->assertNull(ProfileBg::badgeFill('#ffffff0b')); // near-white: theme fallback
        $this->assertNull(ProfileBg::badgeFill('#fefefe0b'));
        $this->assertNull(ProfileBg::badgeFill('blue')); // not a hex8 value
        $this->assertNull(ProfileBg::badgeFill('#3b82f6')); // missing alpha
    }

    public function test_normalize_accepts_only_palette_values(): void
    {
        $this->assertSame('#22c55e0b', ProfileBg::normalize('#22C55E0B'));
        $this->assertNull(ProfileBg::normalize(''));
        $this->assertNull(ProfileBg::normalize('#ff00000b')); // not in the palette
        $this->assertNull(ProfileBg::normalize(null));
        $this->assertNull(ProfileBg::normalize(42));
    }

    public function test_two_tone_builds_the_picker_diagonal(): void
    {
        $gradient = ProfileBg::twoTone('#3b82f60b');
        $this->assertStringContainsString('linear-gradient(225deg', $gradient);
        $this->assertStringContainsString('#3b82f6 0%', $gradient);
        $this->assertStringContainsString('#3b82f60b 50%', $gradient);
        $this->assertSame('var(--color-field)', ProfileBg::twoTone('bogus'));
    }
}
