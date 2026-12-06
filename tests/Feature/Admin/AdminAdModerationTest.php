<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;
use Tests\Support\ImageFixtures;

/**
 * C §۵.۴/§۸.۴/§۱۰.۱/§۱۰.۲ — the ad moderation side of the admin panel.
 * The review queue opens with a SOFT claim (review_claims, 10 minutes,
 * C-T19); approve/reject go ONLY through AdAdminService (C-T23), reject
 * requires the public reason and the internal one never reaches the user
 * (C-T24); a double click is ONE transition and ONE log (C-T22); the
 * observer role can look but never mutate (C-T12); admin text is escaped
 * (C-T18); the admin edit passes row_version, the full E §7 validation and
 * the ads.edit_locked gate; suspend/unsuspend ride the machine (T10/T11).
 */
final class AdminAdModerationTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // this suite is POST-heavy (uploads + submits + admin logins) and the
        // route-level throttle buckets share one per-IP counter in tests
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    protected function makeAdAdmin(string $role = 'ad_manager'): Admin
    {
        $admin = Admin::create([
            'name' => 'مدیر آگهی تست',
            'email' => strtolower($role).'.'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole($role);

        return $admin->fresh();
    }

    protected function loginAs(Admin $admin): TestResponse|self
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        $done = $this->post('/admin/two-factor/challenge', ['code' => $code])
            ->assertRedirect(route('admin.home'));
        $cookie = (string) ($done->getCookie(AdminAuth::COOKIE)?->getValue() ?? '');
        Assert::assertNotSame('', $cookie);

        return $this->withCookie(AdminAuth::COOKIE, $cookie);
    }

    /** A pending_review ad with review_mode=manual — the queue's source. */
    protected function manualPendingAd(): Ad
    {
        $this->actingAs($this->user);
        $ad = $this->draftAd();
        foreach (range(1, 2) as $i) {
            $this->upload($ad, [ImageFixtures::upload($i === 1 ? 'car-640x480.jpg' : 'car-640x480.png')])->assertRedirect();
        }
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        Assert::assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
        $fresh = $ad->fresh();
        $fresh->forceFill(['review_mode' => 'manual'])->saveQuietly();

        return $fresh;
    }

    #[Test]
    public function c_t19_the_review_claim_is_a_ten_minute_soft_lock(): void
    {
        $ad = $this->manualPendingAd();
        $first = $this->makeAdAdmin();
        $second = $this->makeAdAdmin();
        $page = $this->loginAs($first);

        // opening the review page claims the ad
        $page->get('/admin/ads/review/'.$ad->id)->assertOk();
        $claim = DB::table('review_claims')->where('ad_id', $ad->id)->first();
        $this->assertNotNull($claim);
        $this->assertSame($first->id, (int) $claim->admin_id);
        Assert::assertSame(600, strtotime((string) $claim->expires_at) - strtotime((string) $claim->claimed_at));

        // the second admin sees the in-review notice and cannot act
        $secondPage = $this->loginAs($second);
        $secondPage->get('/admin/ads/review/'.$ad->id)
            ->assertOk()
            ->assertSee(__('admin.ads.in_review'));
        $secondPage->post('/admin/ads/review/'.$ad->id.'/approve')->assertForbidden();
        $secondPage->post('/admin/ads/review/'.$ad->id.'/reject', ['reason_public' => 'دلیل عمومی تست رد آگهی'])->assertForbidden();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);

        // the claimant can always re-enter and act; deciding releases the claim
        $page = $this->loginAs($first);
        $page->post('/admin/ads/review/'.$ad->id.'/approve')->assertRedirect();
        $this->assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status);
        $this->assertNull(DB::table('review_claims')->where('ad_id', $ad->id)->first());

        // expiry frees the claim: backdate past the 10 minutes
        $ad2 = $this->manualPendingAd();
        $page = $this->loginAs($first);
        $page->get('/admin/ads/review/'.$ad2->id)->assertOk();
        DB::table('review_claims')->where('ad_id', $ad2->id)->update([
            'claimed_at' => TehranClock::now()->utc()->subMinutes(11),
            'expires_at' => TehranClock::now()->utc()->subMinute(),
        ]);
        $secondPage = $this->loginAs($second);
        $secondPage->get('/admin/ads/review/'.$ad2->id)->assertOk()->assertDontSee(__('admin.ads.in_review'));
        $secondPage->post('/admin/ads/review/'.$ad2->id.'/approve')->assertRedirect();

        // the owner of a live claim can release it
        $ad3 = $this->manualPendingAd();
        $page = $this->loginAs($first);
        $page->get('/admin/ads/review/'.$ad3->id)->assertOk();
        $page->post('/admin/ads/review/'.$ad3->id.'/release')->assertRedirect();
        $this->assertNull(DB::table('review_claims')->where('ad_id', $ad3->id)->first());
    }

    #[Test]
    public function c_t22_a_double_click_reject_is_one_transition_and_one_log(): void
    {
        $ad = $this->manualPendingAd();
        $admin = $this->makeAdAdmin();
        $page = $this->loginAs($admin);
        $page->get('/admin/ads/review/'.$ad->id)->assertOk();

        $payload = ['reason_public' => 'متن دلیل عمومی برای رد این آگهی', 'reason_internal' => 'دلیل داخلی: تصاویر با آگهی دیگر یکسان است'];
        $page->post('/admin/ads/review/'.$ad->id.'/reject', $payload)->assertRedirect();
        $page->post('/admin/ads/review/'.$ad->id.'/reject', $payload)->assertRedirect(); // double click

        $this->assertSame(Ad::STATUS_REJECTED, $ad->fresh()->status);
        $this->assertSame(1, DB::table('ad_status_history')->where('ad_id', $ad->id)->where('to_status', Ad::STATUS_REJECTED)->count());
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'ad.status_changed')->where('subject_id', $ad->id)->where('meta->to', Ad::STATUS_REJECTED)->count());
    }

    #[Test]
    public function c_t24_reject_needs_a_public_reason_and_the_internal_one_never_leaks(): void
    {
        $ad = $this->manualPendingAd();
        $admin = $this->makeAdAdmin();
        $page = $this->loginAs($admin);
        $page->get('/admin/ads/review/'.$ad->id)->assertOk();

        // without the public reason the reject is refused
        $page->post('/admin/ads/review/'.$ad->id.'/reject', ['reason_internal' => 'فقط دلیل داخلی برای تست'])->assertSessionHasErrors('reason_public');
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);

        $page->post('/admin/ads/review/'.$ad->id.'/reject', [
            'reason_public' => 'دلیل عمومی قابل نمایش به کاربر برای رد',
            'reason_internal' => 'دلیل داخلی محرمانه برای تیم بازبینی',
        ])->assertRedirect();
        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_REJECTED, $fresh->status);
        $this->assertSame('دلیل عمومی قابل نمایش به کاربر برای رد', $fresh->reject_reason_public);
        $this->assertSame('دلیل داخلی محرمانه برای تیم بازبینی', $fresh->reject_reason_internal);

        // the owner's preview shows ONLY the public reason
        $this->actingAs($this->user);
        $this->get('/panel/ads/'.$fresh->id)
            ->assertOk()
            ->assertSee('دلیل عمومی قابل نمایش به کاربر برای رد')
            ->assertDontSee('دلیل داخلی محرمانه برای تیم بازبینی');
    }

    #[Test]
    public function c_t12_the_observer_role_looks_but_never_touches(): void
    {
        $ad = $this->manualPendingAd();
        $observer = $this->makeAdAdmin('observer');
        $page = $this->loginAs($observer);

        $page->get('/admin/ads')->assertOk();
        $page->get('/admin/ads/'.$ad->id)->assertOk();

        $page->get('/admin/ads/review/'.$ad->id)->assertForbidden(); // the queue needs ads.review
        $page->post('/admin/ads/review/'.$ad->id.'/approve')->assertForbidden();
        $page->post('/admin/ads/review/'.$ad->id.'/reject', ['reason_public' => 'متن دلیل عمومی تست'])->assertForbidden();
        $page->post('/admin/ads/'.$ad->id.'/suspend', ['reason_public' => 'متن دلیل عمومی تست', 'reason' => 'دلیل داخلی تست تعلیق'])->assertForbidden();
        $page->put('/admin/ads/'.$ad->id, ['price' => 500, 'reason' => 'دلیل ویرایش تست', 'row_version' => (int) $ad->row_version])->assertForbidden();

        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
        $this->assertSame(450000000, (int) $ad->fresh()->price);
    }

    #[Test]
    public function c_t18_admin_pages_escape_ad_text(): void
    {
        $ad = $this->manualPendingAd();
        DB::table('ads')->where('id', $ad->id)->update(['title' => 'فروش <script>alert("xss")</script> پراید']);

        $admin = $this->makeAdAdmin();
        $this->loginAs($admin)->get('/admin/ads/'.$ad->id)
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    #[Test]
    public function admin_edit_passes_row_version_validation_and_the_locked_gate(): void
    {
        $ad = $this->manualPendingAd();
        DB::table('ads')->where('id', $ad->id)->update(['status' => Ad::STATUS_ACTIVE]);
        $manager = $this->makeAdAdmin();
        $page = $this->loginAs($manager);

        // a stale row_version is refused
        $page->put('/admin/ads/'.$ad->id, [
            'price' => 500, 'mileage' => 46000, 'reason' => 'اصلاح قیمت پس از تماس با کاربر',
            'row_version' => (int) $ad->row_version - 1,
        ])->assertSessionHasErrors('row_version');
        $this->assertSame(450000000, (int) $ad->fresh()->price);

        // a valid edit: the free fields change, an admin_edit revision is kept
        $page->put('/admin/ads/'.$ad->id, [
            'price' => 500, 'mileage' => 46000, 'reason' => 'اصلاح قیمت پس از تماس با کاربر',
            'row_version' => (int) $ad->row_version,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $fresh = $ad->fresh();
        $this->assertSame(500, (int) $fresh->price);
        $this->assertSame(46000, (int) $fresh->mileage);
        $revision = DB::table('ad_revisions')->where('ad_id', $ad->id)->where('kind', 'admin_edit')->latest('id')->first();
        $this->assertNotNull($revision);
        $log = DB::table('audit_logs')->where('event_type', 'ad.edited')->where('subject_id', $ad->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('اصلاح قیمت پس از تماس با کاربر', (string) json_decode((string) $log->meta, true)['reason']);
        $fields = array_values(array_filter(explode(',', (string) (json_decode((string) $log->meta, true)['fields'] ?? ''))));
        sort($fields);
        $this->assertSame(['mileage', 'price'], $fields);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.edited', 'actor_type' => 'admin', 'subject_id' => $ad->id]);

        // the locked fields are owner-only: the manager's brand change is ignored
        $page->put('/admin/ads/'.$ad->id, [
            'price' => 600, 'brand_id' => 999, 'year' => 1395, 'reason' => 'تلاش برای تغییر فیلد قفل‌شده',
            'row_version' => (int) $fresh->row_version,
        ])->assertRedirect();
        $afterLock = $ad->fresh();
        $this->assertSame(600, (int) $afterLock->price);
        $this->assertSame($this->brandId, (int) $afterLock->brand_id); // untouched
        $this->assertSame(1404, (int) $afterLock->year);

        // the owner with ads.edit_locked can change them
        $owner = $this->makeAdAdmin('owner');
        $ownerPage = $this->loginAs($owner);
        $ownerPage->put('/admin/ads/'.$ad->id, [
            'price' => 600, 'brand_id' => $this->brandId, 'year' => 1395, 'reason' => 'تصحیح برند و سال طبق سند خودرو',
            'row_version' => (int) $afterLock->row_version,
        ])->assertRedirect();
        $final = $ad->fresh();
        $this->assertSame(1395, (int) $final->year);
    }

    #[Test]
    public function suspend_and_unsuspend_move_between_t10_and_t11(): void
    {
        $ad = $this->manualPendingAd();
        // force ACTIVE with a lifetime, as an earlier approval would have left it
        DB::table('ads')->where('id', $ad->id)->update([
            'status' => Ad::STATUS_ACTIVE,
            'expires_at' => TehranClock::now()->utc()->addDays(5),
        ]);
        $expires = $ad->fresh()->expires_at;
        $admin = $this->makeAdAdmin();
        $page = $this->loginAs($admin);

        $page->post('/admin/ads/'.$ad->id.'/suspend', [
            'reason_public' => 'متن دلیل عمومی برای تعلیق آگهی',
            'reason' => 'دلیل داخلی: گزارش کاربران درباره قیمت غیرواقعی',
        ])->assertRedirect();
        $suspended = $ad->fresh();
        $this->assertSame(Ad::STATUS_SUSPENDED, $suspended->status);
        $this->assertNotNull($suspended->retention_anchor_at);
        $this->assertDatabaseHas('ad_status_history', ['ad_id' => $ad->id, 'to_status' => Ad::STATUS_SUSPENDED, 'actor_type' => 'admin']);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.status_changed', 'subject_id' => $ad->id]);

        // unsuspend returns the ad to active with its lifetime preserved (T11)
        $page->post('/admin/ads/'.$ad->id.'/unsuspend')->assertRedirect();
        $restored = $ad->fresh();
        $this->assertSame(Ad::STATUS_ACTIVE, $restored->status);
        $this->assertNull($restored->retention_anchor_at);
        $this->assertSame($expires->toDateTimeString(), $restored->expires_at->toDateTimeString());
    }
}
