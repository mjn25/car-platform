<?php

namespace Tests\Feature\Public;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module G — the public surface. ONLY active ads exist here: the detail
 * page renders the §13.3 allow-list behind a canonical `/ads/{id}-{slug}`
 * URL (a wrong slug 301s), sold/deleted answer 410 (permanent) while the
 * other non-active states answer a temporary 404 (E-T59: pending is never
 * 410), the listing orders by bump then activation and filters, and the
 * sitemap/robots expose nothing private. Cards are identified by their
 * canonical URLs because every fixture shares the same generated title.
 */
final class PublicAdPagesTest extends AdImageTestCase
{
    protected function canonical(Ad $ad): string
    {
        return '/ads/'.$ad->id.'-'.(string) $ad->slug;
    }

    /** Force a non-active state without touching the history. */
    protected function forceStatus(Ad $ad, string $status): void
    {
        DB::table('ads')->where('id', $ad->id)->update([
            'status' => $status,
            'ended_at' => TehranClock::now()->utc(),
            'retention_anchor_at' => TehranClock::now()->utc(),
        ]);
    }

    #[Test]
    public function g_t01_the_active_ad_page_renders_only_the_public_allow_list(): void
    {
        $ad = $this->activeAd();
        Auth::logout(); // the pages must work without any session

        $response = $this->get($this->canonical($ad));
        $response->assertOk();
        $html = $response->getContent();

        // the allowed content is visible
        $this->assertStringContainsString('پژو', $html);
        $this->assertStringContainsString((string) $ad->title, $html);
        $this->assertStringContainsString('خودروی تمیز', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString($this->canonical($ad), $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('_m.webp', $html); // medium images (URL base is env-dependent)

        // and the private surface NEVER leaks into the HTML
        $this->assertStringNotContainsString('09121234567', $html);
        $this->assertStringNotContainsString('admin_note', $html);
        $this->assertStringNotContainsString('reject_reason', $html);
    }

    #[Test]
    public function g_t02_a_wrong_slug_301s_to_the_canonical_url(): void
    {
        $ad = $this->activeAd();
        Auth::logout();

        $this->get('/ads/'.$ad->id.'-wrong-slug')
            ->assertStatus(301)
            ->assertRedirect($this->canonical($ad));
        $this->get('/ads/'.$ad->id)->assertStatus(301)->assertRedirect($this->canonical($ad));
        $this->get($this->canonical($ad))->assertOk();
        $this->get('/ads/99999-peugeot-206-1404')->assertNotFound();
    }

    #[Test]
    public function g_t03_sold_and_deleted_ads_answer_410(): void
    {
        $sold = $this->activeAd();
        $this->actingAs($this->user)->post("/panel/ads/{$sold->id}/mark-sold")->assertRedirect();
        $deleted = $this->activeAd();
        $this->actingAs($this->user)->delete("/panel/ads/{$deleted->id}")->assertRedirect();
        Auth::logout();

        $gone = $this->get($this->canonical($sold));
        $gone->assertStatus(410);
        // the gone page tells nothing about the ad
        $this->assertStringNotContainsString((string) $sold->title, $gone->getContent());
        $this->get($this->canonical($deleted))->assertStatus(410);
    }

    #[Test]
    public function g_t04_the_other_non_active_states_are_a_temporary_404(): void
    {
        // pending_review: E-T59 — a TEMPORARY 404, never 410. A pending ad
        // is a FIRST submit left for the moderation job (submitting an
        // ACTIVE ad is not allowed — §8.1)
        $this->actingAs($this->user);
        $draft = $this->draftAd();
        $pending = $this->activeAd();
        DB::table('ads')->where('id', $pending->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);
        $rejected = $this->activeAd();
        $this->forceStatus($rejected, Ad::STATUS_REJECTED);
        $expired = $this->activeAd();
        $this->forceStatus($expired, Ad::STATUS_EXPIRED);
        $suspended = $this->activeAd();
        $this->forceStatus($suspended, Ad::STATUS_SUSPENDED);
        Auth::logout();

        foreach ([$draft, $pending, $rejected, $expired, $suspended] as $hidden) {
            // resolution is by id; every non-active state answers 404
            $this->get('/ads/'.$hidden->id.'-x')->assertNotFound();
        }
    }

    #[Test]
    public function g_t05_the_listing_orders_by_bump_then_activation_and_filters(): void
    {
        $a = $this->activeAd(); // oldest activation, but bumped JUST NOW
        $b = $this->activeAd();
        $c = $this->activeAd(); // newest activation, never bumped
        DB::table('ads')->where('id', $a->id)->update(['bumped_at' => TehranClock::now()->utc()]);
        Auth::logout();

        $html = $this->get('/ads')->assertOk()->getContent();
        $posA = strpos($html, $this->canonical($a));
        $posB = strpos($html, $this->canonical($b));
        $posC = strpos($html, $this->canonical($c));
        $this->assertLessThan($posC, $posA, 'bumped first');
        $this->assertLessThan($posB, $posC, 'then by activation');

        // a sold ad leaves the public listing
        $sold = $this->activeAd();
        $this->actingAs($this->user)->post("/panel/ads/{$sold->id}/mark-sold")->assertRedirect();
        Auth::logout();
        $this->get('/ads')->assertOk()->assertDontSee($this->canonical($sold), false);

        // filters
        $this->get('/ads?brand=peugeot')->assertOk()->assertSee($this->canonical($a), false);
        $this->get('/ads?brand=renault')->assertOk()->assertDontSee($this->canonical($a), false);
        $this->get('/ads?city=tehran')->assertOk()->assertSee($this->canonical($a), false);
        $this->get('/ads?condition=zero')->assertOk()->assertDontSee($this->canonical($a), false);
        $this->get('/ads?price_min=500000000')->assertOk()->assertDontSee($this->canonical($a), false);
    }

    #[Test]
    public function g_t06_the_sitemap_and_robots_expose_only_the_public_surface(): void
    {
        $visible = $this->activeAd();
        $pending = $this->activeAd();
        DB::table('ads')->where('id', $pending->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);
        $sold = $this->activeAd();
        $this->actingAs($this->user)->post("/panel/ads/{$sold->id}/mark-sold")->assertRedirect();
        Auth::logout();

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString($this->canonical($visible), $sitemap);
        $this->assertStringContainsString('<loc>', $sitemap);
        $this->assertStringNotContainsString('/ads/'.$pending->id.'-', $sitemap);
        $this->assertStringNotContainsString('/ads/'.$sold->id.'-', $sitemap);

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /panel', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('sitemap.xml', $robots);
    }

    #[Test]
    public function us_adm_03_the_listing_search_matches_the_title(): void
    {
        $a = $this->activeAd();
        $b = $this->activeAd();
        DB::table('ads')->where('id', $a->id)->update([
            'title' => 'پژو ۲۰۶ پانوراما',
            'slug' => 'peugeot-206-panorama',
        ]);
        $a = $a->fresh(); // the canonical URL rides the stored slug
        Auth::logout();

        $this->get('/ads?search='.urlencode('پانوراما'))->assertOk()
            ->assertSee($this->canonical($a), false)
            ->assertDontSee($this->canonical($b), false);

        // a LIKE wildcard input stays literal — no wildcard leak, page 200
        $this->get('/ads?search='.urlencode('%'))->assertOk();
    }

    #[Test]
    public function us_adm_03_the_home_hero_renders_the_search_and_six_categories(): void
    {
        // the catalog of this TestCase carries ONE brand — the hero wants SIX tiles
        for ($i = 2; $i <= 6; $i++) {
            DB::table('brands')->insert([
                'name_fa' => 'برند '.$i,
                'name_en' => 'Brand '.$i, 'slug' => 'brand-'.$i, 'is_active' => true,
            ]);
        }

        Auth::logout();
        $page = $this->get('/')->assertOk();

        // the wireframe: the big search box and the six-category section
        $page->assertSee(__('public.home_search_ph'), false);
        $page->assertSee(__('public.home_categories'), false);
        $page->assertSee(__('public.home_search_btn'), false);

        // the six leading active brands render as tiles linking the brand-filtered listing
        $brandSlugs = DB::table('brands')->where('is_active', true)->orderBy('id')->limit(6)->pluck('slug')->all();
        $this->assertCount(6, $brandSlugs);
        foreach ($brandSlugs as $slug) {
            $page->assertSee('brand='.$slug, false);
        }
    }
}
