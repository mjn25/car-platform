<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Console\ModeratePendingCommand;
use App\Modules\Ads\Events\AdBumped;
use App\Modules\Ads\Events\AdPendingReview;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §10/§8.2/§8.3 — US-E-11/E-12/E-13: the three maintenance flows of a
 * published ad. ads:expire lapses ONLY the ads past expires_at with
 * ended_at=expires_at and is idempotent (E-T35); renew works inside
 * ads.renew.window_days with the per-document messages, respects max_times
 * and goes through the FULL pipeline again (E-T36/E-T37); bump obeys the
 * TEHRAN calendar-day quotas (E-T38) and only ever touches an ACTIVE ad
 * (E-T39) without extending its lifetime.
 */
final class AdExpireRenewBumpTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
    }

    /** Puts an ACTIVE ad past its lifetime through the documented expire job. */
    protected function expireAd(Ad $ad): void
    {
        DB::table('ads')->where('id', $ad->id)->update(['expires_at' => TehranClock::now()->utc()->subHour()]);
        $this->artisan('ads:expire')->assertSuccessful();
        Assert::assertSame(Ad::STATUS_EXPIRED, $ad->fresh()->status);
    }

    /** A submitted ad still waiting for review (the pictures arrive first). */
    protected function pendingAd(int $images = 2): Ad
    {
        $ad = $this->draftAd();
        $this->upload($ad, array_map(
            static fn (int $i): UploadedFile => ImageFixtures::upload($i === 1 ? 'car-640x480.jpg' : 'car-640x480.png'),
            range(1, $images),
        ))->assertRedirect();
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        Assert::assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);

        return $ad->fresh();
    }

    /** A rejected ad: submit + an admin rejection (T4). */
    protected function rejectedAd(int $images = 2): Ad
    {
        $ad = $this->pendingAd($images);
        AdStateMachine::transitionAndNotify($ad->fresh(), Ad::STATUS_REJECTED, 'admin', 1, 'TEST', 'دلیل عمومی تست برای رد کردن این آگهی');
        Assert::assertSame(Ad::STATUS_REJECTED, $ad->fresh()->status);

        return $ad->fresh();
    }

    #[Test]
    public function e_t35_expire_lapses_only_the_lapsed_ads_and_is_idempotent(): void
    {
        $lapsed = $this->activeAd(2);
        DB::table('ads')->where('id', $lapsed->id)->update(['expires_at' => TehranClock::now()->utc()->subHour()]);
        $future = $this->activeAd(2);
        $pending = $this->pendingAd(2);
        $draft = $this->draftAd();

        $this->artisan('ads:expire')->assertSuccessful();

        $expired = $lapsed->fresh();
        $this->assertSame(Ad::STATUS_EXPIRED, $expired->status);
        $this->assertSame($expired->expires_at->toDateTimeString(), $expired->ended_at->toDateTimeString()); // E §10
        $this->assertSame($expired->expires_at->toDateTimeString(), $expired->retention_anchor_at->toDateTimeString()); // E §11.1
        $this->assertDatabaseHas('ad_status_history', [
            'ad_id' => $lapsed->id, 'from_status' => Ad::STATUS_ACTIVE, 'to_status' => Ad::STATUS_EXPIRED, 'actor_type' => 'system',
        ]);

        // idempotent: a re-run changes nothing at all
        $historyCount = DB::table('ad_status_history')->where('ad_id', $lapsed->id)->count();
        $rowVersion = (int) $expired->row_version;
        $this->artisan('ads:expire')->assertSuccessful();
        $this->assertSame($historyCount, DB::table('ad_status_history')->where('ad_id', $lapsed->id)->count());
        $this->assertSame($rowVersion, (int) $lapsed->fresh()->row_version);

        $this->assertSame(Ad::STATUS_ACTIVE, $future->fresh()->status);
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $pending->fresh()->status);
        $this->assertSame(Ad::STATUS_DRAFT, $draft->fresh()->status);
    }

    #[Test]
    public function e_t37_a_valid_renew_returns_the_ad_to_review_and_a_fresh_lifetime(): void
    {
        Event::fake([AdPendingReview::class]);
        $ad = $this->activeAd(2);
        $this->expireAd($ad);
        $expiredEndedAt = $ad->fresh()->ended_at;

        $this->post("/panel/ads/{$ad->id}/renew")
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status');

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status); // T7
        $this->assertSame('auto', $fresh->review_mode);
        $this->assertNotNull($fresh->pending_since);
        $this->assertNull($fresh->ended_at);
        $this->assertNull($fresh->retention_anchor_at);
        $this->assertSame(1, (int) $fresh->renewed_count);
        $this->assertDatabaseHas('ad_status_history', [
            'ad_id' => $ad->id, 'from_status' => Ad::STATUS_EXPIRED, 'to_status' => Ad::STATUS_PENDING_REVIEW, 'rule_code' => 'RENEW',
        ]);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.renewed', 'subject_id' => $ad->id]);

        Event::assertDispatched(AdPendingReview::class, fn (AdPendingReview $e): bool => $e->adId === (int) $ad->id && $e->reason === 'renew');

        // the full pipeline runs again; approval gives a FRESH lifetime (§8.2)
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $active = $ad->fresh();
        $this->assertSame(Ad::STATUS_ACTIVE, $active->status);
        $this->assertGreaterThan($expiredEndedAt, $active->expires_at);
        $this->assertGreaterThan(TehranClock::now()->utc(), $active->expires_at);
    }

    #[Test]
    public function e_t36_renew_is_refused_outside_the_window_with_its_message(): void
    {
        $ad = $this->activeAd(2);
        $this->expireAd($ad);
        $past = TehranClock::now()->utc()->subDays((int) Settings::get('ads.renew.window_days'))->subDay();
        DB::table('ads')->where('id', $ad->id)->update(['ended_at' => $past, 'retention_anchor_at' => $past]);

        $this->post("/panel/ads/{$ad->id}/renew")
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('error', __('ads.errors.renew_window_passed'));

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_EXPIRED, $fresh->status);
        $this->assertSame(0, (int) $fresh->renewed_count);
    }

    #[Test]
    public function e_t36_renew_respects_max_times(): void
    {
        $this->setSetting('ads.renew.max_times', 1);
        $ad = $this->activeAd(2);
        $this->expireAd($ad);
        $this->post("/panel/ads/{$ad->id}/renew")->assertRedirect();
        $this->assertSame(1, (int) $ad->fresh()->renewed_count);

        // approve the renewal, lapse the ad again: the second renew hits the cap
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        $this->expireAd($ad);
        $this->post("/panel/ads/{$ad->id}/renew")
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('error', __('ads.errors.renew_max_reached'));
        $this->assertSame(1, (int) $ad->fresh()->renewed_count);
        $this->assertSame(Ad::STATUS_EXPIRED, $ad->fresh()->status);

        // max_times = 0 means unlimited
        $this->setSetting('ads.renew.max_times', 0);
        $this->post("/panel/ads/{$ad->id}/renew")->assertRedirect();
        $this->assertSame(2, (int) $ad->fresh()->renewed_count);
    }

    #[Test]
    public function e_t36_renew_is_only_for_expired_ads(): void
    {
        $active = $this->activeAd(2);
        $this->post("/panel/ads/{$active->id}/renew")
            ->assertRedirect(route('panel.ads.preview', $active->id))
            ->assertSessionHas('error', __('ads.errors.renew_only_expired'));
        $this->assertSame(Ad::STATUS_ACTIVE, $active->fresh()->status);
        $this->assertSame(0, (int) $active->fresh()->renewed_count);

        $pending = $this->pendingAd(2);
        $this->post("/panel/ads/{$pending->id}/renew")
            ->assertRedirect()
            ->assertSessionHas('error', __('ads.errors.renew_only_expired'));
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $pending->fresh()->status);
        $this->assertSame(0, (int) $pending->fresh()->renewed_count);
    }

    #[Test]
    public function e_t38_bump_follows_the_tehran_day_quota_and_never_extends_the_lifetime(): void
    {
        Event::fake([AdBumped::class]);
        $ad = $this->activeAd(2);
        $expiresBefore = $ad->fresh()->expires_at;

        $this->post("/panel/ads/{$ad->id}/bump")
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status');

        $bump = DB::table('ad_bumps')->where('ad_id', $ad->id)->first();
        $this->assertNotNull($bump);
        $this->assertSame($this->user->id, (int) $bump->user_id);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.bumped', 'subject_id' => $ad->id]);
        Event::assertDispatched(AdBumped::class, fn (AdBumped $e): bool => $e->adId === (int) $ad->id);
        $this->assertSame($expiresBefore->toDateTimeString(), $ad->fresh()->expires_at->toDateTimeString()); // §8.3 step 4

        // a SECOND bump on the same TEHRAN calendar day is refused (per_ad_per_day = 1)
        $this->post("/panel/ads/{$ad->id}/bump")
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('error', __('ads.errors.bump_daily_limit'));
        $this->assertSame(1, DB::table('ad_bumps')->where('ad_id', $ad->id)->count());

        // after midnight Tehran the quota resets
        DB::table('ad_bumps')->where('ad_id', $ad->id)->update(['bumped_at' => TehranClock::now()->utc()->subDays(2)]);
        $this->post("/panel/ads/{$ad->id}/bump")->assertRedirect();
        $this->assertSame(2, DB::table('ad_bumps')->where('ad_id', $ad->id)->count());
    }

    #[Test]
    public function e_t38_bump_respects_the_per_user_daily_quota(): void
    {
        $this->setSetting('ads.bump.per_user_per_day', 1);
        $first = $this->activeAd(2);
        $second = $this->activeAd(2);

        $this->post("/panel/ads/{$first->id}/bump")->assertRedirect();
        $this->post("/panel/ads/{$second->id}/bump")
            ->assertRedirect(route('panel.ads.preview', $second->id))
            ->assertSessionHas('error', __('ads.errors.bump_daily_limit'));
        $this->assertSame(1, DB::table('ad_bumps')->count());
    }

    #[Test]
    public function e_t39_bump_is_refused_for_every_non_active_state(): void
    {
        $ad = $this->activeAd(2);
        AdStateMachine::transitionAndNotify($ad->fresh(), Ad::STATUS_EXPIRED, 'system', null);
        $this->post("/panel/ads/{$ad->id}/bump")->assertForbidden();
        $this->assertSame(0, DB::table('ad_bumps')->count());

        $pending = $this->pendingAd(2);
        $this->post("/panel/ads/{$pending->id}/bump")->assertForbidden();
        $rejected = $this->rejectedAd(2);
        $this->post("/panel/ads/{$rejected->id}/bump")->assertForbidden();
        $draft = $this->draftAd();
        $this->post("/panel/ads/{$draft->id}/bump")->assertForbidden();
        $this->assertSame(0, DB::table('ad_bumps')->count());
    }

    #[Test]
    public function foreign_ads_answer_404_for_renew_and_bump(): void
    {
        $owner = $this->makeUser();
        $ad = $this->activeAd(2, $owner);
        $this->actingAs($this->user); // activeAd switched the acting user to the owner

        $this->post("/panel/ads/{$ad->id}/renew")->assertNotFound();
        $this->post("/panel/ads/{$ad->id}/bump")->assertNotFound();
    }
}
