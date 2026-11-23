<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Contracts\LimitResult;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Events\AdPendingReview;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdService;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Ads\Support\AdValidator;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\FakeGate;
use Tests\TestCase;

/**
 * E §۶.۱/§۶.۲/§۷ — US-E-01/E-02 (draft create/edit, full validation) and the
 * SUBMIT pipeline up to T2: E-T05..E-T15, E-T18, E-T19, E-T20.
 */
final class AdCreateValidateTest extends TestCase
{
    use RefreshDatabase;

    private FakeGate $gate;

    private int $cityId = 1;

    private int $brandId;

    private int $modelId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gate = new FakeGate;
        $this->app->bind(ModerationGate::class, fn () => $this->gate);

        $this->brandId = (int) DB::table('brands')->insertGetId([
            'name_fa' => 'پژو', 'name_en' => 'Peugeot', 'slug' => 'peugeot', 'is_active' => true,
        ]);
        $this->modelId = (int) DB::table('car_models')->insertGetId([
            'brand_id' => $this->brandId, 'name_fa' => '۲۰۶', 'slug' => '206',
            'is_active' => true, 'year_from' => 1390, 'year_to' => 1405,
        ]);
        DB::table('cities')->insert(['id' => $this->cityId, 'province_id' => 1, 'name_fa' => 'تهران', 'slug' => 'tehran', 'is_active' => true]);
        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک');
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک');
        $this->setSetting('ads.min_images', 0); // images arrive in S5; zero allows submit
    }

    #[Test]
    public function e_t05_a_suspended_user_cannot_create_a_draft(): void
    {
        $user = $this->makeUser('suspended');

        $this->expectException(RuntimeException::class);
        AdService::createDraft($user);
    }

    #[Test]
    public function e_t06_draft_saves_incomplete_but_submit_reports_field_errors(): void
    {
        $user = $this->makeUser();

        $ad = AdService::createDraft($user);
        $this->assertSame(Ad::STATUS_DRAFT, $ad->status);
        $this->assertSame($user->phone, $ad->contact_phone); // snapshot at creation

        // SOFT save: two fields only, everything else empty → OK, still draft
        $saved = AdService::saveDraft($ad, $user->id, ['year' => '۱۴۰۴', 'fuel_type' => 'petrol']);
        $this->assertSame(1404, $saved->year); // Persian digits normalized
        $this->assertSame(Ad::STATUS_DRAFT, $saved->status);

        // FULL submit with missing fields → per-field errors, still draft
        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")
            ->assertRedirect()
            ->assertSessionHasErrors(['brand_id', 'model_id', 'city_id', 'description']);
        $this->assertSame(Ad::STATUS_DRAFT, $ad->fresh()->status);
        $this->assertNull($ad->fresh()->first_submitted_at);
    }

    #[Test]
    public function e_t07_a_model_of_another_brand_is_rejected(): void
    {
        $brandB = (int) DB::table('brands')->insertGetId(['name_fa' => 'برند ب', 'name_en' => 'Brand B', 'slug' => 'brand-b', 'is_active' => true]);
        $modelB = (int) DB::table('car_models')->insertGetId(['brand_id' => $brandB, 'name_fa' => 'مدل ب', 'slug' => 'model-b', 'is_active' => true]);

        [$errors] = $this->checkFull(['brand_id' => $this->brandId, 'model_id' => $modelB]);

        $this->assertArrayHasKey('model_id', $errors);
        $this->assertSame(__('ads.validation.model_mismatch'), $errors['model_id']);
    }

    #[Test]
    public function e_t08_year_bounds_and_the_soft_model_range_warning(): void
    {
        // jalali 1339 < 1340 → rejected
        [$errors] = $this->checkFull(['year' => 1339]);
        $this->assertSame(__('ads.validation.year_invalid'), $errors['year']);

        // jalali 1404 (inside 1390..1405) → no error, no warning
        [$errors2, $warnings2] = $this->checkFull(['year' => 1404]);
        $this->assertArrayNotHasKey('year', $errors2);
        $this->assertNotContains('year_outside_model_range', $warnings2);

        // jalali 1380 outside the model range → SOFT warning, not an error
        [$errors3, $warnings3] = $this->checkFull(['year' => 1380]);
        $this->assertArrayNotHasKey('year', $errors3);
        $this->assertContains('year_outside_model_range', $warnings3);

        // gregorian 1959 < 1960 → rejected
        [$errors4] = $this->checkFull(['year' => 1959, 'year_calendar' => 'gregorian']);
        $this->assertArrayHasKey('year', $errors4);
    }

    #[Test]
    public function e_t09_zero_condition_forces_mileage_zero_and_drops_body_condition(): void
    {
        [, , $data] = $this->checkFull(['condition' => 'zero', 'mileage' => 55000, 'body_condition' => 'accident']);
        $this->assertSame(0, $data['mileage']);
        $this->assertNull($data['body_condition']);
    }

    #[Test]
    public function e_t10_price_rules_for_fixed_call_and_bounds(): void
    {
        // call + price → rejected
        [$errors] = $this->checkFull(['price_type' => 'call']);
        $this->assertArrayHasKey('price', $errors);

        // fixed without price → rejected
        [$errors2] = $this->checkFull(['price' => null]);
        $this->assertArrayHasKey('price', $errors2);

        // below ads.price.min → the bounds message
        [$errors3] = $this->checkFull(['price' => (int) Settings::get('ads.price.min') - 1]);
        $this->assertSame(__('ads.validation.price_bounds'), $errors3['price']);
    }

    #[Test]
    public function e_t11_installment_requires_down_payment_and_cash_forbids_it(): void
    {
        // installment without down_payment → rejected
        [$errors] = $this->checkFull(['sale_type' => 'installment', 'down_payment' => null]);
        $this->assertArrayHasKey('down_payment', $errors);
        $this->assertSame(__('ads.validation.down_payment_invalid'), $errors['down_payment']);

        // installment with down_payment >= price → rejected
        [$errors2] = $this->checkFull(['sale_type' => 'installment', 'down_payment' => 999999999999]);
        $this->assertArrayHasKey('down_payment', $errors2);

        // cash with down_payment → rejected
        [$errors3] = $this->checkFull(['down_payment' => 100]);
        $this->assertArrayHasKey('down_payment', $errors3);
    }

    #[Test]
    public function e_t12_description_is_normalized_and_stripped_of_html(): void
    {
        $user = $this->makeUser();
        $ad = AdService::createDraft($user);

        $saved = AdService::saveDraft($ad, $user->id, [
            'description' => "<b>سلام</b>  ۴ لاستیک  نو\u{200C}است   <script>alert(1)</script>",
        ]);

        $this->assertStringNotContainsString('<script>', (string) $saved->description);
        $this->assertStringNotContainsString('<b>', (string) $saved->description);
        $this->assertStringContainsString('4', (string) $saved->description);
        $this->assertDoesNotMatchRegularExpression('/  +/u', (string) $saved->description);
    }

    #[Test]
    public function e_t14_submit_with_fewer_than_min_images_is_rejected(): void
    {
        $user = $this->makeUser();
        $this->setSetting('ads.min_images', 2);
        $ad = $this->completeDraft($user);
        $this->insertImage($ad, 1); // 1 of 2

        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")
            ->assertRedirect()
            ->assertSessionHasErrors(['images']);
        $this->assertSame(Ad::STATUS_DRAFT, $ad->fresh()->status);
    }

    #[Test]
    public function e_t03_a_second_submit_of_the_same_ad_is_idempotent(): void
    {
        $user = $this->makeUser();
        $ad = $this->completeDraft($user);

        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect(route('panel.ads.preview', $ad->id));
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);

        // second click / second tab → message, no double transition
        $historyCount = DB::table('ad_status_history')->where('ad_id', $ad->id)->count();
        $this->from('/panel/ads')->post("/panel/ads/{$ad->id}/submit")
            ->assertRedirect('/panel/ads')->assertSessionHas('error');
        $this->assertStringContainsString('قبلاً ارسال شده', (string) session('error'));
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
        $this->assertSame($historyCount, DB::table('ad_status_history')->where('ad_id', $ad->id)->count());
    }

    #[Test]
    public function e_t13_content_violations_keep_the_ad_draft(): void
    {
        $user = $this->makeUser();
        $this->gate->violations = ['PHONE_IN_TEXT' => __('ads.violation.PHONE_IN_TEXT')];
        $ad = $this->completeDraft($user);

        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")
            ->assertRedirect()
            ->assertSessionHasErrors(['description']);
        $this->assertSame(Ad::STATUS_DRAFT, $ad->fresh()->status);
        $this->assertNull($ad->fresh()->first_submitted_at);
    }

    #[Test]
    public function e_t18_exceeded_limits_keep_the_ad_draft_with_a_retry_time(): void
    {
        $user = $this->makeUser();
        $this->gate->limits = LimitResult::exceeded('سقف روزانه', now()->addHours(2));
        $ad = $this->completeDraft($user);

        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")
            ->assertRedirect()->assertSessionHas('error');
        $this->assertStringContainsString('سقف آگهی شما پر است', (string) session('error'));
        $this->assertStringContainsString('سقف روزانه', (string) session('error'));
        $this->assertSame(Ad::STATUS_DRAFT, $ad->fresh()->status);
    }

    #[Test]
    public function e_t15_successful_submit_lands_in_pending_review_not_active(): void
    {
        Event::fake([AdPendingReview::class]);
        $user = $this->makeUser();
        $ad = $this->completeDraft($user);

        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect(route('panel.ads.preview', $ad->id));

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status); // NEVER active directly
        $this->assertSame('auto', $fresh->review_mode); // ads.moderation_mode = auto_then_manual
        $this->assertNotNull($fresh->pending_since);
        $this->assertNotNull($fresh->submitted_at);
        $this->assertNull($fresh->first_published_at); // not public yet

        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.submitted', 'subject_id' => $ad->id]);
        $this->assertDatabaseHas('ad_status_history', ['ad_id' => $ad->id, 'to_status' => Ad::STATUS_PENDING_REVIEW]);
        Event::assertDispatched(AdPendingReview::class);
    }

    #[Test]
    public function e_t19_e_t20_title_and_slug_are_built_once_and_resubmit_writes_a_revision(): void
    {
        $user = $this->makeUser();
        $ad = $this->completeDraft($user);

        $this->actingAs($user);
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $first = $ad->fresh();
        $this->assertSame('پژو ۲۰۶ ۱۴۰۴', $first->title);
        $this->assertSame('peugeot-206-1404', $first->slug);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]{1,190}$/', (string) $first->slug);

        // system rejection, then resubmit: title/slug unchanged, revision written
        AdStateMachine::transition($first, Ad::STATUS_REJECTED, 'system', null, 'RULE', 'دلیل عمومی رد آگهی', 'داخلی');
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $second = $ad->fresh();
        $this->assertSame($first->title, $second->title);
        $this->assertSame($first->slug, $second->slug);
        $this->assertDatabaseHas('ad_revisions', ['ad_id' => $ad->id, 'kind' => 'resubmit']);
    }

    #[Test]
    public function a_user_holds_at_most_ten_open_drafts(): void
    {
        $user = $this->makeUser();
        for ($i = 0; $i < 10; $i++) {
            AdService::createDraft($user);
        }

        $this->actingAs($user)->post('/panel/ads')
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(10, Ad::where('user_id', $user->id)->count());
    }

    #[Test]
    public function another_users_ad_is_404_not_403(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $ad = AdService::createDraft($owner);

        $this->actingAs($other);
        $this->get("/panel/ads/{$ad->id}/edit")->assertNotFound();
        $this->put("/panel/ads/{$ad->id}", ['year' => '1400'])->assertNotFound();
        $this->post("/panel/ads/{$ad->id}/submit")->assertNotFound();
    }

    // ---- helpers ----

    /** @return array{0: array<string,string>, 1: list<string>, 2: array<string,mixed>} */
    private function checkFull(array $overrides): array
    {
        $data = array_merge($this->validBase(), $overrides);

        return AdValidator::checkFull($data);
    }

    /** Every field REQUIRED at submit time, filled with valid values. */
    private function validBase(): array
    {
        return [
            'brand_id' => $this->brandId, 'model_id' => $this->modelId,
            'year' => 1404, 'year_calendar' => 'jalali', 'condition' => 'used',
            'city_id' => $this->cityId, 'mileage' => 85000, 'fuel_type' => 'petrol',
            'gearbox' => 'manual', 'body_condition' => 'unpainted',
            'sale_type' => 'cash', 'price_type' => 'fixed', 'price' => 450000000,
            'description' => 'خودروی تمیز، بدون رنگ، لاستیک‌ها نو.',
        ];
    }

    private function completeDraft(User $user): Ad
    {
        $ad = AdService::createDraft($user);
        AdService::saveDraft($ad, $user->id, $this->validBase());

        return $ad->fresh();
    }

    private function insertImage(Ad $ad, int $position): void
    {
        DB::table('ad_images')->insert([
            'ad_id' => $ad->id, 'disk' => 'public_media',
            'path_original' => 'ads/26/01/'.Str::random(40).'.webp',
            'path_medium' => 'ads/x_m.webp', 'path_thumb' => 'ads/x_t.webp',
            'position' => $position, 'width' => 1600, 'height' => 1200,
            'size_bytes' => 100000, 'sha256' => str_repeat('a', 64), 'created_at' => now('UTC'),
        ]);
    }

    private function setSetting(string $key, mixed $value): void
    {
        // the documented write path (A §4.6) — also clears the cache
        Settings::set($key, $value, null, 'تنظیم مقدار آزمایشی برای این تست');
    }

    private function makeUser(string $status = 'active'): User
    {
        $user = User::create([
            'name' => 'کاربر آزمون',
            'phone' => '0912'.sprintf('%07d', random_int(0, 9999999)),
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => $status,
        ])->fresh();

        // accept the seeded terms/privacy versions so terms.accepted passes
        foreach (DB::table('terms_documents')->whereIn('type', ['terms', 'privacy'])->get() as $doc) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id,
                'terms_document_id' => $doc->id,
                'type' => $doc->type,
                'version' => $doc->version,
                'body_sha256' => $doc->body_sha256,
                'accepted_at' => now('UTC'),
            ]);
        }

        return $user;
    }
}
