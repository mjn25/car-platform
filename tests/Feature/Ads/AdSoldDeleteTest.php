<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Events\AdVisibilityChanged;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §8.4 — US-E-14/US-E-15: the owner takes the ad OFF the market.
 * mark-sold (T8: active/expired, ended_at+anchor=now) and delete (T9: the
 * five writable states, with the irreversible confirmation) both remove the
 * ad from the public query IMMEDIATELY (E-T40) with a visibility event
 * (temporary=false → 410 for G). A foreign ad stays 404 and every illegal
 * state combination is refused without touching the row.
 */
final class AdSoldDeleteTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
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
    public function e_t40_marking_an_active_ad_sold_takes_it_off_the_market(): void
    {
        Event::fake([AdVisibilityChanged::class]);
        $ad = $this->activeAd(3);
        $before = $ad->fresh();

        $this->post("/panel/ads/{$ad->id}/mark-sold")
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status');

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_SOLD, $fresh->status);
        $this->assertNotNull($fresh->ended_at);
        $this->assertNotNull($fresh->retention_anchor_at);
        $this->assertSame((int) $before->row_version + 1, (int) $fresh->row_version);

        // immediately out of the public query (E-T40)
        $this->assertSame(0, Ad::query()->public()->where('id', $ad->id)->count());

        $history = DB::table('ad_status_history')->where('ad_id', $ad->id)->latest('id')->first();
        $this->assertSame('active', $history->from_status);
        $this->assertSame('sold', $history->to_status);
        $this->assertSame('user', $history->actor_type);

        Event::assertDispatched(AdVisibilityChanged::class, fn (AdVisibilityChanged $e): bool => $e->adId === (int) $ad->id && $e->becamePublic === false && $e->temporary === false);
    }

    #[Test]
    public function e_t40_deleting_the_ad_removes_it_immediately_and_softly(): void
    {
        Event::fake([AdVisibilityChanged::class]);
        $ad = $this->activeAd(3);
        $images = $this->liveIds($ad);

        $this->delete("/panel/ads/{$ad->id}")
            ->assertRedirect()
            ->assertSessionHas('status');

        $row = DB::table('ads')->where('id', $ad->id)->first(); // withTrashed by hand: the row STAYS (purge is module L)
        $this->assertSame(Ad::STATUS_DELETED, $row->status);
        $this->assertNotNull($row->deleted_at);
        $this->assertNotNull($row->ended_at);
        $this->assertNotNull($row->retention_anchor_at);

        // out of the public query AND of the owner's normal lookups
        $this->assertSame(0, Ad::query()->public()->where('id', $ad->id)->count());
        $this->assertNull(Ad::query()->find($ad->id));

        // soft: the image rows and the history stay (nothing is force-deleted)
        foreach ($images as $imageId) {
            $image = DB::table('ad_images')->where('id', $imageId)->first();
            $this->assertNotNull($image, "image {$imageId}");
        }
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.status_changed', 'subject_id' => $ad->id]);

        Event::assertDispatched(AdVisibilityChanged::class, fn (AdVisibilityChanged $e): bool => $e->adId === (int) $ad->id && $e->becamePublic === false && $e->temporary === false);
    }

    #[Test]
    public function sold_and_delete_work_from_the_states_the_transition_table_allows(): void
    {
        // T8: sold from active AND expired
        $expired = $this->activeAd(2);
        AdStateMachine::transitionAndNotify($expired->fresh(), Ad::STATUS_EXPIRED, 'system', null); // T6
        $this->post("/panel/ads/{$expired->id}/mark-sold")->assertRedirect();
        $this->assertSame(Ad::STATUS_SOLD, $expired->fresh()->status);

        // T9: delete from pending_review (§11.4: the preview page keeps ONLY delete)
        $pending = $this->pendingAd(2);
        $this->delete("/panel/ads/{$pending->id}")->assertRedirect();
        $this->assertSame(Ad::STATUS_DELETED, $pending->fresh()->status);

        // T9: delete from draft and rejected
        $draft = $this->draftAd();
        $this->delete("/panel/ads/{$draft->id}")->assertRedirect();
        $this->assertSame(Ad::STATUS_DELETED, $draft->fresh()->status);

        $rejected = $this->rejectedAd(2);
        $this->delete("/panel/ads/{$rejected->id}")->assertRedirect();
        $this->assertSame(Ad::STATUS_DELETED, $rejected->fresh()->status);
    }

    #[Test]
    public function illegal_state_combinations_are_refused_without_touching_the_row(): void
    {
        // sold is only for active/expired (T8)
        $draft = $this->draftAd();
        $before = $draft->fresh();
        $this->post("/panel/ads/{$draft->id}/mark-sold")->assertForbidden();
        $this->assertSame(Ad::STATUS_DRAFT, $draft->fresh()->status);
        $this->assertSame((int) $before->row_version, (int) $draft->fresh()->row_version);

        $pending = $this->pendingAd(2);
        $this->post("/panel/ads/{$pending->id}/mark-sold")->assertForbidden();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $pending->fresh()->status);

        $rejected = $this->rejectedAd(2);
        $this->post("/panel/ads/{$rejected->id}/mark-sold")->assertForbidden();
        $this->assertSame(Ad::STATUS_REJECTED, $rejected->fresh()->status);

        // sold ads are history: not deletable (T9 has no sold → deleted)
        $sold = $this->activeAd(2);
        AdStateMachine::transitionAndNotify($sold->fresh(), Ad::STATUS_SOLD, 'user', $this->user->id); // T8
        $this->delete("/panel/ads/{$sold->id}")->assertForbidden();
        $this->assertSame(Ad::STATUS_SOLD, $sold->fresh()->status);
    }

    #[Test]
    public function foreign_ads_answer_404_and_a_deleted_ad_is_gone_for_good(): void
    {
        $owner = $this->makeUser();
        $ad = $this->activeAd(2, $owner);
        $this->actingAs($this->user); // activeAd switched the acting user to the owner

        $this->post("/panel/ads/{$ad->id}/mark-sold")->assertNotFound();
        $this->delete("/panel/ads/{$ad->id}")->assertNotFound();

        $own = $this->activeAd(2);
        $this->delete("/panel/ads/{$own->id}")->assertRedirect();
        $this->delete("/panel/ads/{$own->id}")->assertNotFound(); // already trashed
        $this->post("/panel/ads/{$own->id}/mark-sold")->assertNotFound();
    }

    #[Test]
    public function guests_are_sent_to_login_before_anything_else(): void
    {
        $ad = $this->activeAd(2);
        auth()->guard('web')->logout(); // activeAd() had signed the owner in
        $this->assertGuest();

        $this->post("/panel/ads/{$ad->id}/mark-sold")->assertRedirect(route('login'));
        $this->delete("/panel/ads/{$ad->id}")->assertRedirect(route('login'));
        $this->put("/panel/ads/{$ad->id}", ['price' => 5])->assertRedirect(route('login'));
    }
}
