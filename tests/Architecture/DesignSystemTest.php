<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * The design system (docs/design-system.md) — DS step 1 (base): the
 * tokens, the layouts and the behavior JS are contractual, so the
 * reference values are asserted literally. DS-T01..DS-T09.
 */
class DesignSystemTest extends TestCase
{
    private static function read(string $rel): string
    {
        $path = dirname(__DIR__, 2).'/'.$rel;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }

    /** DS-T01 — the token layer: fonts, dark variant, light/dark palettes. */
    public function test_app_css_carries_the_reference_tokens(): void
    {
        $css = self::read('resources/css/app.css');

        // §1 fonts — the six IRANYekan weight mappings + the vendored Vazirmatn
        self::assertStringContainsString('iranyekanweblightfanum.woff', $css);
        self::assertStringContainsString('font-weight: 100 349', $css);
        self::assertStringContainsString('font-weight: 851 999', $css);
        self::assertStringContainsString('Vazirmatn-var.woff2', $css);
        // §1 weight re-mapping (no harsh bold)
        self::assertStringContainsString('--font-weight-medium: 450', $css);
        self::assertStringContainsString('--font-weight-bold: 650', $css);
        // §2 the class-strategy dark variant (the next-themes equivalent)
        self::assertStringContainsString('@custom-variant dark', $css);
        // §3 light palette anchors
        self::assertStringContainsString('--color-cream: oklch(98.3% 0 0)', $css);
        self::assertStringContainsString('--color-brand: #323232', $css);
        self::assertStringContainsString('--color-green: #1aba6b', $css);
        // §3 dark palette anchors (polar inversion of the CTA)
        self::assertStringContainsString('--color-cream: #0a0a0a', $css);
        self::assertStringContainsString('--color-brand: #ffffff', $css);
        self::assertStringContainsString('--color-onbrand: #141414', $css);
    }

    /** DS-T02 — geometry: the 10px card radius, the hairline shadows, the easing. */
    public function test_app_css_carries_the_geometry_contract(): void
    {
        $css = self::read('resources/css/app.css');

        self::assertStringContainsString('--radius-card: 10px', $css);
        self::assertStringContainsString('--radius-md2: 10px', $css);
        self::assertStringContainsString('--radius-sheet: 24px', $css);
        self::assertStringContainsString('--sh-card: 0 0 0 1px var(--color-edge)', $css);
        self::assertStringContainsString('--sh-seg: 0 1px 3px rgba(23, 23, 23, 0.14)', $css);
        self::assertStringContainsString('--ease-outx: cubic-bezier(0.22, 1, 0.36, 1)', $css);
        // the utilities actually exist
        foreach (['@utility shadow-card', '@utility shadow-sheet', '@utility shadow-seg'] as $utility) {
            self::assertStringContainsString($utility, $css);
        }
    }

    /** DS-T03 — the helper classes keep the reference names (§26). */
    public function test_app_css_carries_the_helper_classes(): void
    {
        $css = self::read('resources/css/app.css');

        foreach (['.tnum', '.bdi', '.snapx', '.no-scrollbar', '.thin-scroll', '.skel', '.img-badge', '.ink-footer', '.page-enter', '.anim-pop', '[data-toast]', '.toast-green'] as $class) {
            self::assertStringContainsString($class, $css);
        }
        self::assertStringContainsString('shimmer 1.4s infinite linear', $css);
        self::assertStringContainsString('unicode-bidi: plaintext', $css);
    }

    /** DS-T04 — the app shell: fa/rtl, the 520px container, viewport, theme colors. */
    public function test_app_layout_matches_the_reference_shell(): void
    {
        $layout = self::read('resources/views/layouts/app.blade.php');

        self::assertStringContainsString('lang="fa" dir="rtl"', $layout);
        self::assertStringContainsString('max-w-[520px]', $layout);
        self::assertStringContainsString('initial-scale=1, maximum-scale=1, user-scalable=no', $layout);
        self::assertStringContainsString('#f4f4f6', $layout);
        self::assertStringContainsString('#0b0b10', $layout);
        // assets + the anti-FOUC pre-paint script
        self::assertStringContainsString("@vite(['resources/css/app.css', 'resources/js/app.js'])", $layout);
        self::assertStringContainsString("localStorage.getItem('theme') === 'dark'", $layout);
        // the shell renders no visible Persian of its own (DoD #5)
        $body = (string) preg_replace('/{{--.*?--}}/s', '', $layout);
        self::assertStringNotContainsString('کاربر', $body);
    }

    /** DS-T05 — the immersive shell exists for the wizard/admin forms. */
    public function test_immersive_layout_differs_only_by_the_shell(): void
    {
        $immersive = self::read('resources/views/layouts/immersive.blade.php');

        self::assertStringContainsString('lang="fa" dir="rtl"', $immersive);
        self::assertStringContainsString('immersive', $immersive);
        self::assertStringNotContainsString('navbar', strtolower((string) preg_replace('/{{--.*?--}}/s', '', $immersive)));
    }

    /** DS-T06 — theme.js: class strategy, light default, no system detection. */
    public function test_theme_js_is_the_next_themes_equivalent(): void
    {
        $js = self::read('resources/js/design/theme.js');

        self::assertStringContainsString('localStorage.setItem(KEY', $js);
        self::assertStringContainsString("classList.toggle('dark'", $js);
        // enableSystem=false — no prefers-color-scheme sniffing
        self::assertStringNotContainsString('matchMedia', $js);
        self::assertStringContainsString('data-theme-toggle', $js);
    }

    /** DS-T07 — haptic.js: the delegate fires once per click on data-haptic. */
    public function test_haptic_js_maps_the_reference_feedback(): void
    {
        $js = self::read('resources/js/design/haptic.js');

        self::assertStringContainsString('navigator.vibrate', $js);
        self::assertStringContainsString('[data-haptic]', $js);
        self::assertStringContainsString('closest(', $js);
    }

    /** DS-T08 — the app entry wires the behavior modules into the vite build. */
    public function test_app_entry_boots_the_design_behavior(): void
    {
        $app = self::read('resources/js/app.js');

        self::assertStringContainsString("from './design/theme'", $app);
        self::assertStringContainsString("from './design/haptic'", $app);
        self::assertStringContainsString('initTheme()', $app);
        self::assertStringContainsString('initHaptics()', $app);
    }

    /** DS-T09 — the vendored font is really there (OFL, variable 100–900). */
    public function test_vazirmatn_is_vendored_with_its_license(): void
    {
        $font = dirname(__DIR__, 2).'/public/fonts/Vazirmatn-var.woff2';
        self::assertFileExists($font);
        self::assertGreaterThan(50000, filesize($font));
        $license = self::read('public/fonts/Vazirmatn-OFL.txt');
        self::assertStringContainsString('SIL Open Font License', $license);
    }
}
