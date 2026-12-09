<?php

namespace App\Modules\Core\Support;

/**
 * DS §19 — the profile color system: the single source for the badge,
 * the fab and the profile band. The palette carries hex8 values (alpha
 * 0b ≈ 4.3%); badgeFill strips to the base-6 fill and falls back to null
 * when the value is missing, malformed or near-white (the theme's green
 * /black takes over). Storage lives in user_profiles.profile_bg (the B
 * profile row is the showroom identity for now) and only palette values
 * are accepted.
 */
final class ProfileBg
{
    /** @var array<string, string> hex8 → name (the §19 palette, verbatim) */
    public const PALETTE = [
        '#3b82f60b' => 'blue',
        '#22c55e0b' => 'green',
        '#d92d2d0b' => 'red',
        '#f973160b' => 'orange',
        '#8b5cf60b' => 'purple',
        '#009ca60b' => 'teal',
        '#eab3080b' => 'yellow',
        '#142b4a0b' => 'navy',
        '#c49a350b' => 'gold',
        '#2021240b' => 'black',
        '#ffffff0b' => 'white',
    ];

    private function __construct() {}

    /** Normalizes a raw input to a palette value ('' → null, unknown → null). */
    public static function normalize(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }
        $value = strtolower(trim($raw));

        return $value === '' ? null : (array_key_exists($value, self::PALETTE) ? $value : null);
    }

    /** The solid base-6 fill, or null when the theme fallback applies. */
    public static function badgeFill(?string $bg): ?string
    {
        if ($bg === null) {
            return null;
        }
        $bg = strtolower(trim($bg));
        if (preg_match('/^#([0-9a-f]{6})0b$/', $bg, $m) !== 1) {
            return null;
        }
        [$r, $g, $b] = sscanf($m[1], '%02x%02x%02x');

        return ($r >= 240 && $g >= 240 && $b >= 240) ? null : '#'.$m[1];
    }

    /** The §19 profile-picker circle: the two-tone 225deg diagonal. */
    public static function twoTone(?string $bg): string
    {
        $bg = $bg !== null ? strtolower(trim($bg)) : '';
        if (array_key_exists($bg, self::PALETTE)) {
            return sprintf('linear-gradient(225deg, %s 0%%, %s 50%%, %s 50%%, %s 100%%)', self::badgeFill($bg) ?? 'var(--color-field)', self::badgeFill($bg) ?? 'var(--color-field)', $bg, $bg);
        }

        return 'var(--color-field)';
    }
}
