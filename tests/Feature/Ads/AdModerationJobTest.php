<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\AdsServiceProvider;
use App\Modules\Ads\Console\ModeratePendingCommand;
use App\Modules\Ads\Contracts\ModerationDecision;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Events\AdVisibilityChanged;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdService;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Ads\Support\NullModerationGate;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeGate;
use Tests\TestCase;

/**
 * E §۶.۲.۱ — US-E-06: system review via `ads:moderate-pending`. Approve →
 * active (E-T16), review → manual queue, reject → rejected with reasons
 * (E-T17); SLA escape to manual (E-T56); manual_only mode never auto-activates
 * (E-T57); crashes leave the ad pending and the batch continues (E-T55);
 * idempotent double runs (E-T58); admin decisions are respected (E-T62);
 * public scope exposes ONLY active ads (E-T48); production refuses to boot
 * without module F (E-T50).
 */
final class AdModerationJobTest extends TestCase
{
    use RefreshDatabase;

    private FakeGate $gate;

    private int $brandId;

    private int $modelId;

    private int $cityId = 1;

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
        Settings::set('ads.min_images', 0, null, 'تنظیم مقدار آزمایشی برای این تست');
    }

    #[Test]
    public function e_t16_approval_activates_the_ad_and_publishes_it(): void
    {
        Event::fake([AdVisibilityChanged::class]);
        $ad = $this->submittedAd();

        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_ACTIVE, $fresh->status);
        $this->assertNotNull($fresh->first_published_at);
        $this->assertNotNull($fresh->last_activated_at);
        $this->assertNull($fresh->review_mode);
        $this->assertNull($fresh->retention_anchor_at);
        // first publish: expires_at = now + ads.active_days (30)
        $this->assertSame(
            $fresh->last_activated_at->copy()->addDays((int) Settings::get('ads.active_days'))->format('Y-m-d H'),
            $fresh->expires_at->format('Y-m-d H')
        );

        Event::assertDispatched(AdVisibilityChanged::class, fn (AdVisibilityChanged $e): bool => $e->adId === (int) $ad->id && $e->becamePublic && ! $e->temporary);
    }

    #[Test]
    public function e_t17_review_sends_it_to_the_manual_queue_and_reject_fills_the_reasons(): void
    {
        // review → still pending_review, review_mode=manual (admin queue)
        $ad = $this->submittedAd();
        $this->gate->decision = ModerationDecision::review('SUSPICIOUS_PRICE', 'قیمت مشکوک');
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status);
        $this->assertSame('manual', $fresh->review_mode);
        $this->assertDatabaseHas('ad_status_history', ['ad_id' => $ad->id, 'rule_code' => 'SUSPICIOUS_PRICE']);

        // reject → rejected with system reasons + anchor
        $ad2 = $this->submittedAd();
        $this->gate->decision = ModerationDecision::reject('DUPLICATE', 'آگهی تکراری است؛ لطفاً ویرایش کنید.', 'duplicate of ad #9');
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $fresh2 = $ad2->fresh();
        $this->assertSame(Ad::STATUS_REJECTED, $fresh2->status);
        $this->assertSame('system', $fresh2->rejected_by);
        $this->assertSame('آگهی تکراری است؛ لطفاً ویرایش کنید.', $fresh2->reject_reason_public);
        $this->assertNotNull($fresh2->retention_anchor_at);
    }

    #[Test]
    public function e_t55_an_evaluation_crash_keeps_the_ad_pending_and_the_batch_continues(): void
    {
        $ad1 = $this->submittedAd();
        $ad2 = $this->submittedAd();
        $ad3 = $this->submittedAd();

        $this->gate->evaluateUsing = function (Ad $ad) use ($ad2): ?\App\Modules\Ads\Contracts\ModerationDecision {
            if ((int) $ad->id === (int) $ad2->id) {
                throw new \RuntimeException('simulated gate crash');
            }

            return null; // default approve
        };

        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();

        $this->assertSame(Ad::STATUS_ACTIVE, $ad1->fresh()->status);
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad2->fresh()->status); // untouched, retried next run
        $this->assertSame(Ad::STATUS_ACTIVE, $ad3->fresh()->status);
    }

    #[Test]
    public function e_t56_an_auto_ad_past_the_sla_goes_to_the_manual_queue(): void
    {
        $ad = $this->submittedAd();
        DB::table('ads')->where('id', $ad->id)->update([
            'pending_since' => now('UTC')->subMinutes((int) Settings::get('ads.auto_review_max_minutes') + 5),
        ]);

        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status); // NOT activated
        $this->assertSame('manual', $fresh->review_mode);
        $this->assertNull($fresh->first_published_at);
    }

    #[Test]
    public function e_t57_manual_only_mode_never_activates_ads_automatically(): void
    {
        Settings::set('ads.moderation_mode', 'manual_only', null, 'تغییر حالت ممیزی به دستی برای آزمون');
        $ad = $this->submittedAd('manual'); // submit under manual_only lands in manual mode

        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status);
        $this->assertSame('manual', $fresh->review_mode);
        $this->assertNull($fresh->first_published_at);
    }

    #[Test]
    public function e_t58_two_runs_process_every_ad_exactly_once(): void
    {
        $this->submittedAd();
        $this->submittedAd();

        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful(); // second run: nothing left

        $pendingToActive = DB::table('ad_status_history')
            ->where('to_status', Ad::STATUS_ACTIVE)
            ->where('from_status', Ad::STATUS_PENDING_REVIEW)
            ->count();
        $this->assertSame(2, $pendingToActive);
        $this->assertSame(0, Ad::where('status', Ad::STATUS_PENDING_REVIEW)->count());
    }

    #[Test]
    public function e_t62_an_admin_decision_before_the_job_is_respected(): void
    {
        $ad = $this->submittedAd();

        // the admin approves it BEFORE the job runs (T3, actor=admin)
        AdStateMachine::transitionAndNotify($ad->fresh(), Ad::STATUS_ACTIVE, 'admin', 1);
        $historyCount = DB::table('ad_status_history')->where('ad_id', $ad->id)->count();

        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();

        $this->assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status);
        $this->assertSame($historyCount, DB::table('ad_status_history')->where('ad_id', $ad->id)->count()); // job skipped it
        $this->assertSame(1, DB::table('ad_status_history')->where('ad_id', $ad->id)->where('actor_type', 'admin')->count());
    }

    #[Test]
    public function e_t48_the_public_scope_contains_only_active_ads(): void
    {
        // activate the first ad via the default-approving job
        $active = $this->submittedAd();
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $this->assertSame(Ad::STATUS_ACTIVE, $active->fresh()->status);

        // then leave the others out of the public scope
        $pending = $this->submittedAd();
        $draft = AdStateMachine::createDraft(['user_id' => $this->user->id], 'user', $this->user->id);
        $rejected = $this->rejectedAd();

        $publicIds = Ad::public()->pluck('id')->all();
        $this->assertContains($active->id, $publicIds);
        $this->assertNotContains($pending->id, $publicIds);
        $this->assertNotContains($draft->id, $publicIds);
        $this->assertNotContains($rejected->id, $publicIds);
        $this->assertSame(1, count($publicIds));
    }

    #[Test]
    public function e_t50_production_never_boots_without_module_f(): void
    {
        // no gate configured: local/testing → NullModerationGate; production → refuse
        $this->assertSame(NullModerationGate::class, AdsServiceProvider::gateClassFor(null, 'testing'));
        $this->assertNull(AdsServiceProvider::gateClassFor(null, 'production'));
        $this->assertNull(AdsServiceProvider::gateClassFor(null, 'staging'));
        // a CONFIGURED, existing gate is honored in production…
        $this->assertSame(NullModerationGate::class, AdsServiceProvider::gateClassFor(NullModerationGate::class, 'production'));
        // …while a configured-but-missing class fails closed
        $this->assertNull(AdsServiceProvider::gateClassFor('NonExistent\\Gate', 'production'));
    }

    // ---- helpers ----

    private User $user;

    private function submittedAd(string $expectedMode = 'auto'): Ad
    {
        if (! isset($this->user)) {
            $this->user = $this->makeUser();
        }
        $ad = AdService::createDraft($this->user);
        AdService::saveDraft($ad, $this->user->id, $this->validFields());
        $this->actingAs($this->user)->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status);
        $this->assertSame($expectedMode, $fresh->review_mode);

        return $fresh;
    }

    private function rejectedAd(): Ad
    {
        $ad = $this->submittedAd();
        AdStateMachine::transitionAndNotify($ad, Ad::STATUS_REJECTED, 'system', null, 'RULE', 'دلیل عمومی رد آگهی', 'داخلی');

        return $ad->fresh();
    }

    private function validFields(): array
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

    private function makeUser(): User
    {
        $user = User::create([
            'name' => 'کاربر آزمون',
            'phone' => '0912'.sprintf('%07d', random_int(0, 9999999)),
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => 'active',
        ])->fresh();
        foreach (DB::table('terms_documents')->get() as $doc) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id, 'terms_document_id' => $doc->id, 'type' => $doc->type,
                'version' => $doc->version, 'body_sha256' => $doc->body_sha256, 'accepted_at' => now('UTC'),
            ]);
        }

        return $user;
    }
}
