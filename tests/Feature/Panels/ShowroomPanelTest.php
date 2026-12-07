<?php

namespace Tests\Feature\Panels;

use App\Modules\Ads\Console\ModeratePendingCommand;
use App\Modules\Ads\Models\Ad;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module J §4 — the showroom panel (free phase). The dashboard shows the
 * usage bar and status cards (J-T11's bar part), the ads table pages at
 * `showroom.list_page_size` with filters (J §4.2), and the BULK actions
 * behave per-item: more than `showroom.bulk_max` rejects the whole
 * request (J-T12), an insufficient bump limit bumps only what fits with
 * a per-item summary (J-T13), every item is logged and resulted
 * separately and a foreign/fake id fails alone without killing the rest
 * (J-T14/T15), bulk delete requires typing «حذف» (J-T16), and the free
 * phase shows only the trial plan with no purchase (J-T20). The stats
 * sums (J-T18) and CSV (J-T19) belong to module N and stay out of scope.
 */
final class ShowroomPanelTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();
        $this->withoutMiddleware(ThrottleRequests::class); // the table fixtures submit >10 ads per minute
    }

    #[Test]
    public function j_t12_the_dashboard_shows_the_usage_bar_and_status_cards(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->activeAd();
        }
        $pending = $this->activeAd();
        DB::table('ads')->where('id', $pending->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);
        $expiring = $this->activeAd();
        DB::table('ads')->where('id', $expiring->id)->update(['expires_at' => now()->utc()->addDays(3)]);

        $html = $this->get('/showroom')->assertOk()->getContent();
        $this->assertStringContainsString('۴ از ۲۰', $html); // usage bar vs the trial ceiling (3 actives, one of them now pending)
        $this->assertStringContainsString('در انتظار تأیید', $html);
        $this->assertStringContainsString('منقضی می‌شود', $html); // the 7-day expiry warning card
    }

    /** An active ad WITHOUT images — bulk fixtures must not hit the upload throttle. */
    protected function activeAdNoImages(): Ad
    {
        $ad = $this->draftAd();
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();

        return $ad->fresh();
    }

    #[Test]
    public function j_t13_the_ads_table_pages_filters_and_searches(): void
    {
        for ($i = 0; $i < 26; $i++) {
            $this->activeAdNoImages();
        }
        DB::table('ads')->where('user_id', $this->user->id)->update(['title' => 'پژو ۲۰۶ سال ۱۴۰۴']);
        $first = DB::table('ads')->where('user_id', $this->user->id)->orderBy('id')->first();
        DB::table('ads')->where('id', $first->id)->update(['title' => 'تیگو دقیقاً یگانه']);

        $page1 = $this->get('/showroom/ads')->assertOk()->getContent();
        $this->assertSame(25, substr_count($page1, 'data-ad-row'));
        $this->assertSame(1, substr_count($this->get('/showroom/ads?page=2')->getContent(), 'data-ad-row'));

        $this->get('/showroom/ads?q=یگانه')->assertOk()
            ->assertSee('تیگو دقیقاً یگانه')->assertDontSee('پژو ۲۰۶ سال ۱۴۰۴', false);

        $pending = $this->activeAd();
        DB::table('ads')->where('id', $pending->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);
        $this->get('/showroom/ads?status=pending')->assertOk()->assertSee((string) $pending->title);
        $this->get('/showroom/ads?tab=archive')->assertOk(); // list-only archive tab
    }

    #[Test]
    public function j_t14_a_bulk_batch_over_the_cap_is_rejected_wholesale(): void
    {
        $this->setSetting('showroom.bulk_max', 5); // the registry floor is 5
        $ids = [];
        for ($i = 0; $i < 6; $i++) {
            $ids[] = $this->activeAd()->id;
        }

        $response = $this->post('/showroom/ads/bulk/mark-sold', ['ids' => $ids])->assertRedirect();
        $response->assertSessionHasErrors('ids');
        foreach ($ids as $id) {
            $this->assertSame(Ad::STATUS_ACTIVE, (string) Ad::query()->find($id)->status); // NOTHING changed
        }
    }

    #[Test]
    public function j_t15_a_group_bump_with_insufficient_limit_bumps_only_what_fits(): void
    {
        $this->setSetting('ads.bump.per_user_per_day', 2);
        $a = $this->activeAd();
        $b = $this->activeAd();
        $c = $this->activeAd();

        $response = $this->post('/showroom/ads/bulk/bump', ['ids' => [$a->id, $b->id, $c->id]])->assertRedirect();

        $response->assertSessionHas('bulk_summary.ok', 2);
        $response->assertSessionHas('bulk_summary.fail', 1);
        $this->assertNotNull(Ad::query()->find($a->id)->bumped_at);
        $this->assertNotNull(Ad::query()->find($b->id)->bumped_at);
        $this->assertNull(Ad::query()->find($c->id)->bumped_at);
    }

    #[Test]
    public function j_t16_bulk_items_are_logged_and_resulted_separately(): void
    {
        $own = $this->activeAd();
        $other = $this->makeUser();
        $foreign = $this->activeAd(2, $other); // someone else's ad
        $this->actingAs($this->user); // the fixture switched to the foreign owner

        $response = $this->post('/showroom/ads/bulk/mark-sold', ['ids' => [$own->id, $foreign->id, 999999]])->assertRedirect();

        $response->assertSessionHas('bulk_summary.ok', 1);
        $response->assertSessionHas('bulk_summary.fail', 2); // the foreign id and the fake one fail ALONE
        $this->assertSame(Ad::STATUS_SOLD, (string) Ad::query()->find($own->id)->status);
        $this->assertSame(Ad::STATUS_ACTIVE, (string) Ad::query()->find($foreign->id)->status);
        $this->assertGreaterThan(0, DB::table('ad_status_history')->where('ad_id', $own->id)->count()); // its own history row
    }

    #[Test]
    public function j_t17_bulk_delete_requires_typing_the_confirm_word(): void
    {
        $a = $this->activeAd();
        $b = $this->activeAd();

        $response = $this->post('/showroom/ads/bulk/delete', ['ids' => [$a->id, $b->id]])->assertRedirect();
        $response->assertSessionHasErrors('confirm');
        $this->assertNotSame(Ad::STATUS_DELETED, (string) Ad::query()->find($a->id)->status);

        $this->post('/showroom/ads/bulk/delete', ['ids' => [$a->id, $b->id], 'confirm' => 'حذف'])->assertRedirect();
        $response->assertSessionHas('bulk_summary.ok', 2);
        $this->assertNotNull(Ad::query()->withTrashed()->find($a->id)->deleted_at);
        $this->assertNotNull(Ad::query()->withTrashed()->find($b->id)->deleted_at);
    }

    #[Test]
    public function j_t18_the_free_phase_shows_only_the_trial_plan_and_no_orders(): void
    {
        $plans = $this->get('/showroom/plans')->assertOk()->getContent();
        // S13: the plans page now lists the REAL catalog — the trial by its
        // readable name (the old stub view showed the code)
        $this->assertStringContainsString('اشتراک آزمایشی نمایشگاه', $plans);
        $this->assertStringContainsString('فعال', $plans);
        $this->assertStringContainsString('به‌زودی', $plans);
        $this->assertStringNotContainsString('type=\"submit\"', $plans); // no purchase button in the free phase

        $this->get('/showroom/orders')->assertOk()->assertSee('هنوز سفارشی ندارید');
    }
}
