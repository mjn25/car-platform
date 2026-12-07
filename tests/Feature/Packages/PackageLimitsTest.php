<?php

namespace Tests\Feature\Packages;

use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\RealModerationGate;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Contracts\SubscriptionQuery;
use App\Modules\Packages\Support\PlanCatalog;
use App\Modules\Packages\Support\PlanLimitResolver;
use App\Modules\Packages\Support\SubscriptionService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module M, part 1 — the catalog and the ceiling channel (M §3/§4/§5/§7.1).
 * Payments stay OFF (`payments.enabled=false`): only the structure, the
 * plan catalog, the free-phase trial subscription and the LIMIT path are
 * built here. The resolver is the ONLY way F and the panels see plan
 * ceilings (M-T18); a personal user keeps resolving the global settings;
 * an unmapped brand falls to tier_1 with a warning (M-T05); prices are
 * copied at order time — here only their catalog side is verified (M-T01).
 */
final class PackageLimitsTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
    }

    protected function makeBusiness(): object
    {
        // the DEFAULT fixture user already carries the terms acceptances —
        // flipping its type avoids the terms.accepted redirect
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();

        return $this->user;
    }

    protected function subscribe(object $user, string $planCode): void
    {
        $planId = (int) DB::table('plans')->where('code', $planCode)->value('id');
        DB::table('subscriptions')->insert([
            'user_id' => (int) $user->id, 'plan_id' => $planId, 'status' => 'active',
            'starts_at' => now()->utc()->subDay(), 'ends_at' => now()->utc()->addDays(29),
            'source_order_id' => null,
        ]);
    }

    protected function varyPrice(Ad $ad): void
    {
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000000 + (int) $ad->id * 1000]);
    }

    #[Test]
    public function m_t01_a_showroom_in_the_free_phase_gets_the_trial_plan_and_its_ceilings(): void
    {
        $user = $this->makeBusiness();

        $this->get('/showroom')->assertOk(); // the visit ensures the trial (M §4.3)

        $subscription = DB::table('subscriptions')->where('user_id', $user->id)->first();
        $this->assertNotNull($subscription, 'the trial subscription was created');
        $this->assertSame('showroom_trial', (string) DB::table('plans')->where('id', $subscription->plan_id)->value('code'));
        $this->assertSame('active', (string) $subscription->status);

        $limits = (new PlanLimitResolver(app(SubscriptionQuery::class)))->forUser($user);
        $this->assertSame(20, $limits->maxActiveAds); // §4.1 trial: 20 active
        $this->assertSame(10, $limits->maxSubmitPerDay); // 10 submits/day
        $this->assertSame(3, $limits->manualBumpPerDay); // 100/month → 3/day [ASSUMPTION: /30]

        // the trial's monthly credit is seeded once into the append-only ledger (M-T21)
        $ledger = DB::table('credit_ledger')->where('user_id', $user->id)->first();
        $this->assertSame(100, (int) $ledger->delta);
        $this->assertSame(100, (int) $ledger->balance_after);
        $this->assertSame('plan_monthly', (string) $ledger->reason);
    }

    #[Test]
    public function m_t02_ensure_trial_is_idempotent(): void
    {
        $user = $this->makeBusiness();
        (new SubscriptionService)->ensureTrial($user);
        (new SubscriptionService)->ensureTrial($user);

        $this->assertSame(1, (int) DB::table('subscriptions')->where('user_id', $user->id)->count());
        $this->assertSame(1, (int) DB::table('credit_ledger')->where('user_id', $user->id)->count());
    }

    #[Test]
    public function m_t03_a_paid_plan_resolves_its_own_ceilings(): void
    {
        $user = $this->makeBusiness();
        $this->subscribe($user, 'showroom_s'); // §4.1: 50 / 20 / 300

        $limits = (new PlanLimitResolver(app(SubscriptionQuery::class)))->forUser($user);
        $this->assertSame(50, $limits->maxActiveAds);
        $this->assertSame(20, $limits->maxSubmitPerDay);
        $this->assertSame(10, $limits->manualBumpPerDay); // 300/30
    }

    #[Test]
    public function m_t04_the_real_gate_limits_showrooms_through_the_plan(): void
    {
        $user = $this->makeBusiness();
        (new SubscriptionService)->ensureTrial($user);
        DB::table('plan_features')->where('plan_id', PlanCatalog::trialPlanId())
            ->where('feature_key', 'max_active_ads')->update(['value' => '{"count":2}']);
        $this->app->bind(ModerationGate::class, RealModerationGate::class);

        $first = $this->activeAd();
        $this->varyPrice($first);
        $this->activeAd();

        $draft = $this->draftAd($user);
        $this->post("/panel/ads/{$draft->id}/submit")->assertRedirect();
        $this->assertStringContainsString('سقف', (string) session('error'));
        $this->assertSame(Ad::STATUS_DRAFT, (string) $draft->fresh()->status); // not a rejection
    }

    #[Test]
    public function m_t05_a_personal_user_never_sees_the_showroom_plans_page(): void
    {
        // the soft redirect lands the personal user on their own orders page
        // [ASSUMPTION: the nearest personal equivalent of «طرح‌ها»]
        $this->get('/showroom/plans')->assertRedirect('/panel/orders');
    }

    #[Test]
    public function m_t06_the_plans_page_lists_the_subscription_plans_with_a_soon_tag(): void
    {
        $user = $this->makeBusiness();
        $this->actingAs($user);
        (new SubscriptionService)->ensureTrial($user);

        $html = (string) $this->get('/showroom/plans')->assertOk()->getContent();
        foreach (['اشتراک آزمایشی نمایشگاه', 'اشتراک پایه نمایشگاه', 'اشتراک حرفه‌ای نمایشگاه', 'اشتراک سازمانی نمایشگاه'] as $name) {
            $this->assertStringContainsString($name, $html);
        }
        $this->assertStringContainsString('به‌زودی', $html); // payments disabled
        $this->assertStringContainsString('سقف آگهی فعال', $html); // the features come from plan_features
    }

    #[Test]
    public function m_t07_an_unmapped_brand_falls_to_the_default_tier(): void
    {
        $brandId = (int) $this->brandId;
        $this->assertSame(1, PlanCatalog::tierForBrand($brandId)); // default tier_1 (M-T05)

        DB::table('brand_tier_map')->insert(['brand_id' => $brandId, 'tier_id' => 2]);
        $this->assertSame(2, PlanCatalog::tierForBrand($brandId));
    }

    #[Test]
    public function m_t08_prices_come_from_the_catalog_per_tier(): void
    {
        $stdId = (int) DB::table('plans')->where('code', 'std')->value('id');
        $this->assertSame(829000, PlanCatalog::priceOf($stdId, 2)); // the doc's base sample at tier_2
        $this->assertSame((int) round(829000 * 0.8, -2), PlanCatalog::priceOf($stdId, 1));
        $this->assertSame((int) round(829000 * 1.25, -2), PlanCatalog::priceOf($stdId, 3));
    }

    #[Test]
    public function m_t09_a_personal_user_keeps_the_global_settings_as_limits(): void
    {
        $limits = (new PlanLimitResolver(app(SubscriptionQuery::class)))->forUser($this->user);
        $this->assertSame((int) Settings::get('ads.max_active_per_user'), $limits->maxActiveAds);
        $this->assertSame((int) Settings::get('ads.submits_per_day'), $limits->maxSubmitPerDay);
        $this->assertSame((int) Settings::get('ads.max_active_same_model'), $limits->maxSimilarSameModelYear);
    }
}
