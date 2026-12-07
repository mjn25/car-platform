<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\AdsServiceProvider;
use App\Modules\Ads\Console\ModeratePendingCommand;
use App\Modules\Ads\Contracts\AdCounter;
use App\Modules\Ads\Contracts\AdDraftData;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\NullModerationGate;
use App\Modules\Ads\Support\RealModerationGate;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

/**
 * Module F — the REAL moderation gate replaces the null one (E §3/§7.2/
 * §6.2.1). Content violations are HARD: the submit fails with a
 * description field error and the ad stays draft. Limits are hard but NOT
 * a rejection: the ad stays draft/rejected with a public reason and a
 * retry time (E-T18). The auto evaluation of pending ads approves the
 * normal ones and sends the suspicious ones (same owner+model+price
 * duplicate, price far from the model's market median) to the manual
 * queue with a rule code — never straight to active on a suspicion.
 */
final class RealModerationGateTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
        $this->app->bind(ModerationGate::class, RealModerationGate::class);
    }

    /** The fixture ads share model+price — vary the price so the duplicate rule never trips inside a fixture. */
    protected function varyPrice(Ad $ad): void
    {
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000000 + (int) $ad->id * 1000]);
    }

    /** @param  array<string, mixed>  $overrides */
    protected function data(string $description, array $overrides = []): AdDraftData
    {
        return new AdDraftData($description, ...array_values(array_merge([
            'title' => 'پژو ۲۰۶ تیپ ۵ ۱۴۰۴',
            'brandNameFa' => 'پژو',
            'modelNameFa' => '۲۰۶',
        ], $overrides)));
    }

    protected function setAdDescription(Ad $ad, string $description): void
    {
        DB::table('ads')->where('id', $ad->id)->update(['description' => $description]);
    }

    #[Test]
    public function f_t01_a_phone_in_the_description_is_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $messages = $gate->contentViolations($this->data('خودروی تمیز. تماس: ۰۹۱۲ ۳۴۵ ۶۷۸۹'));

        $this->assertArrayHasKey('PHONE_IN_TEXT', $messages);
        $this->assertSame(
            (string) __('ads.violations.phone_in_text'),
            $messages['PHONE_IN_TEXT']
        );

        // and through the real submit flow: the ad STAYS draft with the field error
        $ad = $this->draftAd();
        $this->setAdDescription($ad, 'خودروی تمیز. تماس: ۰۹۱۲ ۳۴۵ ۶۷۸۹');
        $this->post("/panel/ads/{$ad->id}/submit")
            ->assertRedirect()->assertSessionHasErrors('description');
        $this->assertSame(Ad::STATUS_DRAFT, (string) $ad->fresh()->status);
    }

    #[Test]
    public function f_t02_a_link_or_domain_is_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $messages = $gate->contentViolations($this->data('اطلاعات کامل در carhashemi.ir و https://t.me/car'));
        $this->assertArrayHasKey('URL_IN_TEXT', $messages);
    }

    #[Test]
    public function f_t03_a_social_handle_is_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $this->assertArrayHasKey('SOCIAL_HANDLE',
            $gate->contentViolations($this->data('برای عکس‌های بیشتر آیدی @car_sales_206 را ببینید')));
        $this->assertArrayHasKey('SOCIAL_HANDLE',
            $gate->contentViolations($this->data('پیگیری در تلگرام')));
    }

    #[Test]
    public function f_t04_showroom_promo_words_are_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $this->assertArrayHasKey('PROMO_TEXT',
            $gate->contentViolations($this->data('فروش عمده به نمایشگاه‌ها و نمایندگی‌ها، پرتخفیف')));
    }

    #[Test]
    public function f_t05_a_mostly_non_persian_description_is_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $messages = $gate->contentViolations($this->data('peugeot 206 panorama model 1404 kheili tamiz'));
        $this->assertArrayHasKey('NOT_PERSIAN', $messages);
    }

    #[Test]
    public function f_t06_repeated_chars_or_words_are_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $this->assertArrayHasKey('REPEATED_CHARS',
            $gate->contentViolations($this->data('سلام سلام سلام سلام سلام سلام سلام')));
        $this->assertArrayHasKey('REPEATED_CHARS',
            $gate->contentViolations($this->data('تلفن کارخواه══════════════════════════')));
    }

    #[Test]
    public function f_t07_profanity_is_a_hard_violation(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $words = (array) config('ads.content.profanity');
        $this->assertNotSame([], $words, 'the profanity list ships configured');
        $this->assertArrayHasKey('PROFANITY',
            $gate->contentViolations($this->data('این ماشین '.$words[0].' است')));
    }

    #[Test]
    public function f_t08_a_clean_description_produces_no_violations(): void
    {
        $gate = new RealModerationGate(app(AdCounter::class));
        $this->assertSame([], $gate->contentViolations(
            $this->data('خودروی تمیز، بدون رنگ، لاستیک‌ها نو، بیمه کامل، فقط ۸۵ هزار کیلومتر.')
        ));
    }

    #[Test]
    public function f_t09_the_active_ceiling_blocks_submit_and_renew_without_rejecting(): void
    {
        $this->setSetting('ads.max_active_per_user', 2);
        $first = $this->activeAd();
        $this->varyPrice($first);
        $this->activeAd();

        $draft = $this->draftAd();
        $this->post("/panel/ads/{$draft->id}/submit")->assertRedirect();
        $this->assertStringContainsString('سقف', (string) session('error')); // a limit message, not a rejection
        $this->assertSame(Ad::STATUS_DRAFT, (string) $draft->fresh()->status); // NOT rejected

        // renew is limited by the same ceiling: an expired ad + a full ceiling → blocked.
        // (The expired ad is made directly from a draft — submitting a third ad is
        // impossible at this ceiling, which is exactly the point.)
        $expired = $this->draftAd();
        DB::table('ads')->where('id', $expired->id)->update([
            'status' => Ad::STATUS_EXPIRED, 'ended_at' => now()->utc(), 'retention_anchor_at' => now()->utc(),
        ]);
        $this->post("/panel/ads/{$expired->id}/renew")->assertRedirect();
        $this->assertSame(Ad::STATUS_EXPIRED, (string) $expired->fresh()->status);
        $this->assertStringContainsString('سقف', (string) session('error'));
    }

    #[Test]
    public function f_t10_the_same_model_ceiling_limits_lookalike_listings(): void
    {
        $this->setSetting('ads.max_active_same_model', 1);
        $this->activeAd(); // model M, the fixture default

        $draft = $this->draftAd(); // same model
        $this->post("/panel/ads/{$draft->id}/submit")->assertRedirect();
        $this->assertStringContainsString('سقف', (string) session('error'));
        $this->assertSame(Ad::STATUS_DRAFT, (string) $draft->fresh()->status);

        // a different model passes the same-model ceiling
        DB::table('car_models')->insert(['id' => $this->modelId + 1, 'brand_id' => $this->brandId,
            'name_fa' => '۲۰۷', 'slug' => '207', 'is_active' => true, 'year_from' => 1390, 'year_to' => 1405]);
        $other = $this->draftAd();
        DB::table('ads')->where('id', $other->id)->update(['model_id' => $this->modelId + 1]);
        $this->post("/panel/ads/{$other->id}/submit")->assertRedirect();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, (string) $other->fresh()->status);
    }

    #[Test]
    public function f_t11_the_daily_submit_ceiling_comes_with_a_retry_time(): void
    {
        $this->setSetting('ads.submits_per_day', 2);
        $first = $this->draftAd();
        $this->post("/panel/ads/{$first->id}/submit")->assertRedirect();
        $second = $this->draftAd();
        $this->post("/panel/ads/{$second->id}/submit")->assertRedirect();

        $third = $this->draftAd();
        $this->post("/panel/ads/{$third->id}/submit")->assertRedirect();
        $this->assertSame(Ad::STATUS_DRAFT, (string) $third->fresh()->status);

        $error = (string) session('error');
        $this->assertStringContainsString('فردا', $error); // the retry hint
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', $error); // with a concrete time
    }

    #[Test]
    public function f_t12_a_normal_pending_ad_is_approved_by_the_auto_evaluation(): void
    {
        $ad = $this->draftAd();
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, (string) $ad->fresh()->status);

        $gate = new RealModerationGate(app(AdCounter::class));
        $decision = $gate->evaluate($ad->fresh());
        $this->assertSame('approve', $decision->decision);
        $this->assertSame('AUTO_OK', $decision->ruleCode);

        // and the job carries it to active (system actor)
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $this->assertSame(Ad::STATUS_ACTIVE, (string) $ad->fresh()->status);
    }

    #[Test]
    public function f_t13_a_same_owner_same_model_same_price_duplicate_goes_to_manual_review(): void
    {
        $original = $this->activeAd(); // the original: model M, price 450,000,000

        $twin = $this->draftAd(); // same model, same price
        $this->post("/panel/ads/{$twin->id}/submit")->assertRedirect();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, (string) $twin->fresh()->status);

        $gate = new RealModerationGate(app(AdCounter::class));
        $decision = $gate->evaluate($twin->fresh());
        $this->assertSame('review', $decision->decision);
        $this->assertSame('DUPLICATE_SUSPECTED', $decision->ruleCode);

        // the job leaves it in the MANUAL queue with the rule code, never auto-active
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $fresh = $twin->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, (string) $fresh->status);
        $this->assertSame('manual', (string) $fresh->review_mode);
        $history = DB::table('ad_status_history')->where('ad_id', $twin->id)
            ->where('to_status', Ad::STATUS_PENDING_REVIEW)->orderByDesc('id')->first();
        $this->assertSame('DUPLICATE_SUSPECTED', (string) $history->rule_code);
        $this->assertStringContainsString((string) $original->id, (string) $history->reason_internal); // the twin reference for the admin
    }

    #[Test]
    public function f_t14_a_price_far_from_the_model_market_median_goes_to_manual_review(): void
    {
        DB::table('car_models')->insert(['id' => $this->modelId + 7, 'brand_id' => $this->brandId,
            'name_fa' => 'پژو پارس', 'slug' => 'pars', 'is_active' => true, 'year_from' => 1390, 'year_to' => 1405]);
        for ($i = 0; $i < 3; $i++) {
            $ad = $this->activeAd(2, $this->makeUser());
            DB::table('ads')->where('id', $ad->id)->update(['model_id' => $this->modelId + 7, 'price' => 100000000]);
        }
        $this->actingAs($this->user); // the fixture switched to the foreign owners

        $outlier = $this->draftAd();
        DB::table('ads')->where('id', $outlier->id)->update(['model_id' => $this->modelId + 7, 'price' => 5000000]);
        $this->post("/panel/ads/{$outlier->id}/submit")->assertRedirect();

        $gate = new RealModerationGate(app(AdCounter::class));
        $decision = $gate->evaluate($outlier->fresh());
        $this->assertSame('review', $decision->decision);
        $this->assertSame('PRICE_OUTLIER', $decision->ruleCode);
    }

    #[Test]
    public function f_t15_the_binding_switches_between_null_and_real_by_environment(): void
    {
        $this->assertSame(NullModerationGate::class, AdsServiceProvider::gateClassFor(null, 'testing'));
        $this->assertSame(NullModerationGate::class, AdsServiceProvider::gateClassFor(null, 'local'));
        $this->assertNull(AdsServiceProvider::gateClassFor(null, 'production')); // missing F forbids the launch
        $this->assertSame(RealModerationGate::class,
            AdsServiceProvider::gateClassFor(RealModerationGate::class, 'production'));
    }
}
