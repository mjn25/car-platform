<?php

namespace Tests\Feature\Design;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * DS step 3 (the public surface) — the home, the listing with the filter
 * sheet and the details with the gallery rendered in the design-system
 * language on the shared layout. DS-T24..DS-T30.
 */
class PublicDesignTest extends TestCase
{
    use RefreshDatabase;

    /** DS-T24 — the new DS-03 components render the reference geometry. */
    public function test_public_components_render(): void
    {
        $card = Blade::render('<x-car-card href="/ads/1-a" :title="$title" :brandLatin="$brandLatin" :meta="$meta" :price="$price" :badges="$badges"/>', [
            'title' => 'Peugeot 207', 'brandLatin' => 'PEUGEOT', 'meta' => '1404',
            'price' => 900000000, 'badges' => [['tone' => 'new', 'label' => 'ZERO']],
        ]);
        $this->assertStringContainsString('rounded-card bg-paper shadow-card', $card);
        $this->assertStringContainsString('data-haptic="4"', $card);
        $this->assertStringContainsString('text-[11px] font-semibold text-dim bdi', str_replace('  ', ' ', $card));
        $this->assertStringContainsString('PEUGEOT', $card);
        $this->assertStringContainsString('bg-brand text-onbrand', $card); // the zero badge

        $priceFull = Blade::render('<x-price mode="full" type="fixed" :price="1234567890"/>');
        $this->assertStringContainsString('text-[16px] leading-6', str_replace('  ', ' ', $priceFull));
        $this->assertStringContainsString('text-price tnum', str_replace('  ', ' ', $priceFull));

        $gallery = Blade::render('<x-gallery :images="$images" alt="car" id="g1"/>', ['images' => [
            ['medium' => '/m.jpg', 'thumb' => '/t.jpg'], ['medium' => '/m2.jpg', 'thumb' => '/t2.jpg'],
        ]]);
        $this->assertStringContainsString('snapx no-scrollbar flex overflow-x-auto', str_replace('  ', ' ', $gallery));
        $this->assertStringContainsString('w-[91%]', $gallery);
        $this->assertStringContainsString('rounded-2xl bg-field', str_replace('  ', ' ', $gallery));
        $this->assertStringContainsString('data-lightbox', $gallery);
        $this->assertStringContainsString('z-[80] bg-black', str_replace('  ', ' ', $gallery));
        $this->assertStringContainsString('size-14', $gallery); // the thumb strip

        $sheet = Blade::render('<x-sheet id="s1" title="T"><input name="a"></x-sheet>');
        $this->assertStringContainsString('data-sheet', $sheet);
        $this->assertStringContainsString('rounded-t-[28px] bg-paper shadow-sheet', str_replace('  ', ' ', $sheet));
        $this->assertStringContainsString('h-1.5 w-10 rounded-full bg-line', str_replace('  ', ' ', $sheet));
        $this->assertStringContainsString('max-h-[var(--sheet-max)]', $sheet);

        $bar = Blade::render('<x-app-bar/>');
        $this->assertStringContainsString('sticky top-0 z-30 border-b border-line bg-paper', str_replace('  ', ' ', $bar));
        $this->assertStringContainsString('data-theme-toggle', $bar);
        $this->assertStringContainsString('block dark:hidden', $bar);
        $this->assertStringContainsString('hidden dark:block', $bar);

        $chip = Blade::render('<x-brand-chip href="/ads?brand=peugeot" :active="true">پژو</x-brand-chip>');
        $this->assertStringContainsString('h-7 max-w-[104px]', str_replace('  ', ' ', $chip));
        $this->assertStringContainsString('border-ink bg-ink text-cream', $chip);

        $badge = Blade::render('<x-verified-badge label="OK"/>');
        $this->assertStringContainsString('rounded-full bg-green-soft', str_replace('  ', ' ', $badge));
    }

    /** DS-T25 — the public vocabulary exists in lang (DoD #5). */
    public function test_public_lang_covers_the_reference_strings(): void
    {
        $lang = require lang_path('fa/public.php');
        foreach ([
            'home_title', 'home_slogan', 'chip_all', 'chip_zero', 'chip_used', 'filter',
            'empty_title', 'empty_sub', 'toman', 'price_contact', 'ads_title', 'details_title',
            'open_gallery', 'gallery_prev', 'close', 'hl_year', 'hl_mileage', 'hl_fuel',
            'hl_gearbox', 'fuel_petrol', 'gearbox_automatic', 'body_unpainted', 'condition_zero',
            'seller_dealer', 'verified', 'filter_title', 'apply_filters', 'gone_title', 'gone_back',
            'row_mileage_km', 'count_ads', 'down_payment_line',
        ] as $key) {
            $this->assertArrayHasKey($key, $lang);
        }
    }

    /** DS-T26 — DoD #5: the public views and language-bearing components carry NO raw Persian. */
    public function test_public_views_carry_no_persian_outside_lang(): void
    {
        $views = [
            'resources/views/public/home.blade.php',
            'resources/views/public/ads/index.blade.php',
            'resources/views/public/ads/show.blade.php',
            'resources/views/public/ads/gone.blade.php',
            'resources/views/public/_filter-sheet.blade.php',
            'resources/views/public/_beacon.blade.php',
            'resources/views/components/price.blade.php',
            'resources/views/components/car-card.blade.php',
        ];
        foreach ($views as $rel) {
            self::assertFileExists(dirname(__DIR__, 3).'/'.$rel);
            $code = (string) file_get_contents(dirname(__DIR__, 3).'/'.$rel);
            // blade comments are allowed to speak Persian; the OUTPUT must not
            $code = (string) preg_replace('/{{--.*?--}}/s', '', $code);
            preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $code, $m);
            $this->assertSame([], $m, "raw Persian outside lang: $rel");
        }
    }

    /** DS-T27 — the home route serves the DS shell (appbar, seg, sheet, navbar). */
    public function test_home_renders_the_design_system_shell(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-theme-toggle', false);
        $response->assertSee('data-seg', false);
        $response->assertSee('data-sheet-open="filter-home"', false);
        $response->assertSee('max-w-[520px]', false);
        // US-ADM-03 (the owner wireframe): the centered hero carries the big
        // car-title search box and the six category tiles replace the old
        // data-shrink identity band on the PLATFORM home (the showroom
        // profile band keeps its own variant)
        $response->assertSee('max-w-3xl', false);
        $response->assertSee('type="search"', false);
        $response->assertSee(__('public.home_search_ph'), false);
        $response->assertSee(__('public.home_categories'), false);
        // the desktop app bar joins the inline nav (the phone keeps the bottom navbar)
        $response->assertSee('hidden items-center gap-1 md:flex', false);
        // the navbar + the impressions beacon (N §5.1) survive the migration
        $response->assertSee('fixed inset-x-0 bottom-0 z-40', false);
        $response->assertSee('/e', false);
        // the stock Laravel welcome page is gone
        $response->assertDontSee('Laravel has an incredibly rich ecosystem');
    }

    /** DS-T28 — the listing: page-header, filter sheet form on GET /ads, pagination. */
    public function test_listing_renders_the_filter_sheet(): void
    {
        $response = $this->get('/ads?condition=zero');

        $response->assertOk();
        $response->assertSee('h-[49px]', false); // the page header
        $response->assertSee('data-sheet-open="filter-ads"', false);
        $response->assertSee('action="'.route('ads.index'), false); // the GET form
        $response->assertSee('name="price_min"', false);
        $response->assertSee('name="price_max"', false);
        // the active filter chip is rendered and removable
        $response->assertSee('aria-pressed="true"', false);
        $response->assertSee('/e', false); // the beacon
    }

    /** DS-T29 — the details view: gallery, highlights, phone endpoint, JSON-LD. */
    public function test_details_view_keeps_the_contract(): void
    {
        $ad = [
            'id' => 12, 'slug' => 'peugeot-207', 'title' => 'پژو ۲۰۷ اتوماتیک',
            'description' => 'توضیحات آگهی',
            'brand' => 'پژو', 'model' => '۲۰۷', 'trim' => 'پانوراما', 'year' => 1402,
            'condition' => 'used', 'city' => 'تهران', 'mileage' => 45300, 'color' => 'سفید',
            'fuel_type' => 'petrol', 'gearbox' => 'automatic', 'body_condition' => 'unpainted',
            'sale_type' => 'cash', 'price_type' => 'fixed', 'price' => 950000000,
            'down_payment' => null, 'installment_count' => null, 'installment_amount' => null,
            'images' => [['medium' => '/m.jpg', 'thumb' => '/t.jpg']],
            'badges' => [], 'pinned' => false,
            'first_published_at' => '2026-01-01T10:00:00+03:30',
            'last_activated_at' => '2026-01-01T10:00:00+03:30', 'bumped_at' => null,
            'seller' => ['public_id' => 'u1', 'type' => 'dealer', 'display_name' => 'نمایشگاه نمونه', 'is_verified' => true],
        ];
        $html = view('public.ads.show', ['ad' => $ad])->render();

        $this->assertStringContainsString('data-gallery', $html);
        $this->assertStringContainsString('data-lightbox', $html);
        $this->assertStringContainsString('\/ads\/12\/phone', $html); // the ONLY phone exit (N §6.2, Js-escaped)
        $this->assertStringContainsString('csrf-token', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('grid-cols-4', $html); // the highlights
        $this->assertStringContainsString('whitespace-pre-line', $html);
        $this->assertStringContainsString('تأییدشده', $html); // via lang
        $this->assertStringContainsString('fixed inset-x-0 top-0 z-40 bg-paper', str_replace('  ', ' ', $html)); // §11 topbar
        // no bottom navbar on details (§10)
        $this->assertStringNotContainsString('fixed inset-x-0 bottom-0 z-40', str_replace('  ', ' ', $html));
    }

    /** DS-T30 — the gone page rides the layout too (the 410 header stays in the controller). */
    public function test_gone_view_renders(): void
    {
        $html = view('public.ads.gone')->render();

        $this->assertStringContainsString('این آگهی دیگر در دسترس نیست', $html);
        $this->assertStringContainsString(route('ads.index'), $html);
    }
}
