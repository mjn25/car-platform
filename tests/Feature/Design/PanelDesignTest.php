<?php

namespace Tests\Feature\Design;

use App\Modules\Ads\Models\Ad;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * DS step 4 (the panel/showroom surfaces) — the dashboard cards, the ad
 * rows, the bars chart and the showroom list rendered in the design-system
 * language on the shared layout; the §19 palette saved through the
 * profile form. DS-T32..DS-T38.
 */
class PanelDesignTest extends AdImageTestCase
{
    /** DS-T32 — the new panel components render the reference geometry. */
    public function test_panel_components_render(): void
    {
        $card = Blade::render('<x-stat-card label="L" :value="$v" tone="ok" href="/a" :active="true"/>', ['v' => '۷']);
        $this->assertStringContainsString('rounded-2xl bg-paper p-3 text-center shadow-card border', $card);
        $this->assertStringContainsString('border-ink', $card);
        $this->assertStringContainsString('text-[20px] font-bold tnum', $card);
        $this->assertStringContainsString('href="/a"', $card);

        $plain = Blade::render('<x-stat-card label="L" :value="$v" tone="warn"/>', ['v' => '۳']);
        $this->assertStringContainsString('text-warn', $plain);
        $this->assertStringContainsString('<div', $plain);

        $row = Blade::render('<x-ad-row :title="$t" :badge="$b" :meta="\'1404\'" :priceType="\'fixed\'" :price="900000000"><x-slot:actions><i>act</i></x-slot:actions></x-ad-row>', [
            't' => 'Peugeot', 'b' => ['tone' => 'new', 'label' => 'ZERO'],
        ]);
        $this->assertStringContainsString('rounded-2xl bg-paper p-2.5 shadow-card', $row);
        $this->assertStringContainsString('w-14 shrink-0 overflow-hidden rounded-xl', $row);
        $this->assertStringContainsString('aspect-ratio: 1/1', $row);
        $this->assertStringContainsString('text-[13.5px] font-bold', $row);
        $this->assertStringContainsString('bg-brand text-onbrand', $row); // the badge
        $this->assertStringContainsString('act', $row); // the actions slot

        $bars = Blade::render('<x-bars-chart :series="$s"/>', ['s' => [
            ['date' => '1404-01-01', 'views' => 0], ['date' => '1404-01-02', 'views' => 5],
        ]]);
        $this->assertStringContainsString('items-end gap-[3px]', $bars);
        $this->assertStringContainsString('bg-brand', $bars);
        $this->assertStringContainsString('height:', $bars); // inline heights

        $menu = Blade::render('<x-menu-row icon="XUser" label="L" href="/p" :badge="2"/>');
        $this->assertStringContainsString('min-h-14 items-center gap-3', $menu);
        $this->assertStringContainsString('rounded-full bg-red', $menu);
        $this->assertStringContainsString('m15 18-6-6 6-6', $menu); // the chevron glyph

        $mark = Blade::render('<x-brand-mark/>');
        $this->assertStringContainsString(\__('public.home_title'), $mark);
        $this->assertStringContainsString('bg-brand text-onbrand', $mark);
    }

    /** DS-T33 — DoD #5: the migrated panel views carry NO raw Persian. */
    public function test_panel_views_carry_no_persian_outside_lang(): void
    {
        $views = [
            'resources/views/panel/home.blade.php',
            'resources/views/panel/ads/index.blade.php',
            'resources/views/panel/ads/stats.blade.php',
            'resources/views/showroom/home.blade.php',
            'resources/views/showroom/ads.blade.php',
            'resources/views/showroom/stats.blade.php',
            'resources/views/components/stat-card.blade.php',
            'resources/views/components/ad-row.blade.php',
            'resources/views/components/menu-row.blade.php',
        ];
        foreach ($views as $rel) {
            self::assertFileExists(dirname(__DIR__, 3).'/'.$rel);
            $code = (string) preg_replace('/{{--.*?--}}/s', '', (string) file_get_contents(dirname(__DIR__, 3).'/'.$rel));
            preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $code, $m);
            $this->assertSame([], $m, "raw Persian outside lang: $rel");
        }
    }

    /** DS-T34 — the panel dashboard: status cards + menu rows + navbar. */
    #[Test]
    public function the_panel_dashboard_renders_the_ds_shell(): void
    {
        $this->actingAs($this->user);

        $response = $this->get('/panel');
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('grid-cols-4', $html); // §24 cards
        $this->assertStringContainsString('min-h-14', $html); // menu rows
        $this->assertStringContainsString('fixed inset-x-0 bottom-0 z-40', $html); // navbar
        $this->assertStringContainsString('/panel/ads?tab=', $html);
    }

    /** DS-T35 — the ads list keeps every action and the tabs. */
    #[Test]
    public function the_ads_list_keeps_the_contract(): void
    {
        $this->actingAs($this->user);
        $ad = $this->activeAd();

        $html = $this->get('/panel/ads?tab=active')->assertOk()->getContent();
        $this->assertStringContainsString((string) $ad->title, $html);
        $this->assertStringContainsString('data-ad-row', $html);
        $this->assertStringContainsString('/panel/ads/'.$ad->id.'/bump', $html);
        $this->assertStringContainsString('/panel/ads/'.$ad->id.'/mark-sold', $html);
        $this->assertStringContainsString('/panel/ads/'.$ad->id.'/stats', $html);
        $this->assertStringContainsString('/panel/ads/'.$ad->id.'/edit', $html);

        $pending = $this->activeAd();
        DB::table('ads')->where('id', $pending->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);
        $pendingHtml = $this->get('/panel/ads?tab=pending')->assertOk()->getContent();
        $this->assertStringNotContainsString('/edit', $pendingHtml); // j_t05 still holds
    }

    /** DS-T36 — the ad stats page: cards + seg periods + the bars chart. */
    #[Test]
    public function the_ad_stats_page_renders_the_chart(): void
    {
        $this->actingAs($this->user);
        $ad = $this->activeAd();

        $html = $this->get("/panel/ads/{$ad->id}/stats")->assertOk()->getContent();
        $this->assertStringContainsString('data-seg', $html); // the period toggle
        $this->assertStringContainsString('items-end gap-[3px]', $html); // the bars
        $this->assertStringContainsString('rounded-2xl bg-paper p-3', str_replace('  ', ' ', $html)); // stat cards
        $this->assertStringContainsString(__('stats.stats_approximate'), $html);
    }

    /** DS-T37 — the showroom dashboard and list on the DS shell. */
    #[Test]
    public function the_showroom_pages_render_the_ds_shell(): void
    {
        $this->actingAs($this->user);
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();
        $this->activeAd();

        $html = $this->get('/showroom')->assertOk()->getContent();
        $this->assertStringContainsString(__('panel.showroom_title'), $html);
        $this->assertStringContainsString('grid-cols-2', $html);
        $this->assertStringContainsString('h-1.5 w-full overflow-hidden rounded-full', str_replace('  ', ' ', $html)); // usage bar

        $list = $this->get('/showroom/ads')->assertOk()->getContent();
        $this->assertStringContainsString('id="bulk-form"', $list); // the bulk form survives
        $this->assertStringContainsString('overflow-x-auto', $list);
    }

    /** DS-T38 — §19: the palette value saves through the profile form. */
    #[Test]
    public function the_profile_saves_a_palette_color_only(): void
    {
        $this->actingAs($this->user);
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();

        $this->put('/account/profile', [
            'business_name' => 'نمایشگاه آزمون',
            'profile_bg' => '#3B82F60B',
        ])->assertRedirect();

        $row = DB::table('user_profiles')->where('user_id', $this->user->id)->first();
        $this->assertSame('#3b82f60b', $row->profile_bg); // normalized

        $this->put('/account/profile', ['profile_bg' => '#ff00000b'])->assertSessionHasErrors('profile_bg');
    }
}
