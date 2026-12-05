<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §9.2 / §13.1 / §13.2 — US-E-04 and the policy half of US-E-03: who may
 * change the pictures of which ad, the max_images ceiling (the sequential
 * half of E-T32; the locking half runs against MySQL in tests/Concurrency),
 * the min_images floor on a published ad (E-T33), renumbering, the exact-set
 * rule of the order route and the hourly upload quota (SEC-T45).
 */
final class AdImagePolicyTest extends AdImageTestCase
{
    #[Test]
    public function e_t24_pictures_cannot_be_changed_while_the_ad_waits_for_review(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->draftAd();
        $this->actingAs($this->user);
        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
        [$first, $second] = $this->liveImages($ad);

        $this->upload($ad, [ImageFixtures::upload('car-640x480.webp')])->assertForbidden();
        $this->removeImage($ad, $first->id)->assertForbidden();
        $this->reorder($ad, [$second->id, $first->id])->assertForbidden();

        // nothing moved: same rows, same order, same files, same status
        $this->assertSame([$first->id, $second->id], $this->liveIds($ad));
        $this->assertSame([1, 2], $this->positions($ad));
        $this->assertCount(6, Storage::disk('public_media')->allFiles());
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.image_removed', 'subject_id' => $ad->id]);
    }

    #[Test]
    public function e_t51_the_image_routes_answer_403_for_every_inactive_ad(): void
    {
        $this->actingAs($this->user);

        foreach ([Ad::STATUS_EXPIRED, Ad::STATUS_SOLD, Ad::STATUS_SUSPENDED, Ad::STATUS_DELETED] as $status) {
            Storage::fake('public_media'); // a clean disk for every state: each iteration uploads its own ad
            $ad = $this->activeAd(2);
            $this->moveTo($ad, $status);
            [$first, $second] = $this->liveImages($ad);

            $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg')])->assertForbidden();
            $this->removeImage($ad, $first->id)->assertForbidden();
            $this->reorder($ad, [$second->id, $first->id])->assertForbidden();

            $this->assertSame($status, $ad->fresh()->status, $status);
            $this->assertSame([$first->id, $second->id], $this->liveIds($ad), $status);
            $this->assertCount(6, Storage::disk('public_media')->allFiles(), $status);
        }
    }

    #[Test]
    public function the_images_of_another_users_ad_are_404_not_403(): void
    {
        $owner = $this->makeUser();
        $ad = $this->activeAd(2, $owner);
        [$first, $second] = $this->liveImages($ad);

        $this->actingAs($this->user);
        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg')])->assertNotFound();
        $this->removeImage($ad, $first->id)->assertNotFound();
        $this->reorder($ad, [$second->id, $first->id])->assertNotFound();

        // and an image of ad B is not reachable through ad A either
        $own = $this->draftAd();
        $this->upload($own, [ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $this->removeImage($own, $first->id)->assertNotFound();

        $this->assertSame([$first->id, $second->id], $this->liveIds($ad));
        $this->assertNull(DB::table('ad_images')->where('id', $first->id)->value('deleted_at'));
        $this->assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status);
    }

    #[Test]
    public function e_t32_uploads_beyond_ads_max_images_are_rejected(): void
    {
        $this->setSetting('ads.max_images', 3);
        $ceiling = __('ads.validation.images_max', ['n' => 3]);
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $this->assertSame([1, 2], $this->positions($ad));

        // three files for the last free slot: the first fills it, the others are refused one by one
        $this->upload($ad, [
            ImageFixtures::upload('car-640x480.webp'),
            ImageFixtures::upload('car-640x480.jpg'),
            ImageFixtures::upload('car-640x480.png'),
        ])->assertRedirect();
        $this->assertSame([$ceiling, $ceiling], $this->imageErrors());
        $this->assertSame([1, 2, 3], $this->positions($ad));
        $this->assertCount(9, Storage::disk('public_media')->allFiles());

        // the ceiling itself: nothing is stored any more
        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg')])->assertRedirect();
        $this->assertSame([$ceiling], $this->imageErrors());
        $this->assertSame([1, 2, 3], $this->positions($ad));
        $this->assertCount(9, Storage::disk('public_media')->allFiles());
        $this->assertSame(3, DB::table('audit_logs')->where('event_type', 'ad.image_added')->count());
    }

    #[Test]
    public function e_t33_deleting_on_an_active_ad_below_min_images_is_rejected(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->activeAd(2);
        $before = $ad->fresh();
        [$first] = $this->liveImages($ad);

        $this->removeImage($ad, $first->id)
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('error');
        $this->assertSame(__('ads.validation.images_min', ['n' => 2]), session('error'));

        // refused = nothing happened: the row, the ad and its history are untouched
        $this->assertNull(DB::table('ad_images')->where('id', $first->id)->value('deleted_at'));
        $this->assertSame([1, 2], $this->positions($ad));
        $this->assertDatabaseHas('ads', ['id' => $ad->id, 'status' => Ad::STATUS_ACTIVE, 'row_version' => $before->row_version]);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.image_removed', 'subject_id' => $ad->id]);

        // the floor protects published ads only: a draft may go below it (submit will complain, E-T14)
        $draft = $this->draftAd();
        $this->upload($draft, [ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $this->removeImage($draft, $this->liveImages($draft)[0]->id)->assertRedirect();
        $this->assertSame(1, count($this->liveImages($draft)));
    }

    #[Test]
    public function deleting_soft_deletes_the_row_renumbers_and_keeps_the_file(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);
        $this->upload($ad, [
            ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png'), ImageFixtures::upload('car-640x480.webp'),
        ])->assertRedirect();
        [$first, $second, $third] = $this->liveImages($ad);

        // the middle picture goes
        $this->removeImage($ad, $second->id)
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHas('status');
        $this->assertSame(__('ads.images.removed'), session('status'));

        $this->assertSoftDeleted('ad_images', ['id' => $second->id]);
        $this->assertSame([$first->id, $third->id], $this->liveIds($ad));
        $this->assertSame([1, 2], $this->positions($ad));
        // E §9.2: the physical file stays until the purge (module L, S9)
        foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
            Storage::disk('public_media')->assertExists($second->{$column});
        }
        // the audit row carries the image id only
        $audit = DB::table('audit_logs')->where('event_type', 'ad.image_removed')->first();
        $this->assertNotNull($audit);
        $this->assertSame($ad->id, (int) $audit->subject_id);
        $this->assertSame('user', $audit->actor_type);
        $this->assertSame($this->user->id, (int) $audit->actor_id);
        $this->assertSame(['image_id' => $second->id], json_decode((string) $audit->meta, true));

        // deleted means gone: a second DELETE answers 404
        $this->removeImage($ad, $second->id)->assertNotFound();
        $this->removeImage($ad, 999999)->assertNotFound();
    }

    #[Test]
    public function the_order_route_needs_exactly_the_current_images_and_renumbers_them(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);
        $this->upload($ad, [
            ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png'), ImageFixtures::upload('car-640x480.webp'),
        ])->assertRedirect();
        [$a, $b, $c] = $this->liveImages($ad);

        // the last picture becomes the main one
        $this->reorder($ad, [$c->id, $a->id, $b->id])
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHas('status');
        $this->assertSame([$c->id, $a->id, $b->id], $this->liveIds($ad));
        $this->assertSame([1, 2, 3], $this->positions($ad));

        // anything but the exact set is refused and moves nothing
        $invalid = __('ads.images.order_invalid');
        $attempts = [
            [$a->id, $b->id],                              // one missing
            [$a->id, $a->id, $b->id, $c->id],              // one twice
            [$c->id, $a->id, $b->id, 999999],              // a foreign id
            [],
            ['x'],
        ];
        foreach ($attempts as $ids) {
            $this->reorder($ad, $ids)->assertRedirect()->assertSessionHas('error');
            $this->assertSame($invalid, session('error'));
            $this->assertSame([$c->id, $a->id, $b->id], $this->liveIds($ad));
        }

        // the order it already has: nothing to do
        $this->reorder($ad, [$c->id, $a->id, $b->id])
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHas('status');
        $this->assertSame(__('ads.panel.no_change'), session('status'));
        $this->assertSame([$c->id, $a->id, $b->id], $this->liveIds($ad));
    }

    #[Test]
    public function sec_t45_the_hourly_upload_quota_is_enforced(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        // 30 requests an hour: the first three carry a picture, the empty ones count all the same
        for ($i = 1; $i <= 30; $i++) {
            $this->upload($ad, $i <= 3 ? [ImageFixtures::upload('car-640x480.jpg')] : [])->assertRedirect();
        }
        $this->assertCount(3, $this->liveImages($ad));

        $this->upload($ad, [ImageFixtures::upload('car-640x480.png')])->assertTooManyRequests();
        $this->assertCount(3, $this->liveImages($ad));

        // the quota is per owner
        $other = $this->makeUser();
        $otherAd = $this->draftAd($other);
        $this->actingAs($other)->upload($otherAd, [ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $this->assertCount(1, $this->liveImages($otherAd));
    }

    #[Test]
    public function a_guest_is_sent_to_login_before_reaching_the_image_routes(): void
    {
        $ad = $this->draftAd();

        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg')])->assertRedirect(route('login'));
        $this->removeImage($ad, 1)->assertRedirect(route('login'));
        $this->reorder($ad, [1])->assertRedirect(route('login'));
        $this->assertSame(0, DB::table('ad_images')->count());
    }

    /** Drives a published ad into one of the four list-only states, only through the machine. */
    private function moveTo(Ad $ad, string $status): void
    {
        $fresh = $ad->fresh();
        $history = DB::table('ad_status_history')->where('ad_id', $ad->id)->count();

        match ($status) {
            Ad::STATUS_EXPIRED => AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_EXPIRED, 'system', null),      // T6
            Ad::STATUS_SOLD => AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_SOLD, 'user', $this->user->id),  // T8
            Ad::STATUS_DELETED => AdStateMachine::transitionAndNotify($fresh, Ad::STATUS_DELETED, 'user', $this->user->id), // T9
            Ad::STATUS_SUSPENDED => AdStateMachine::transitionAndNotify(                                                 // T10
                $fresh, Ad::STATUS_SUSPENDED, 'admin', 1, 'TEST', 'دلیل عمومی تست برای تعلیق آگهی'
            ),
        };

        $this->assertSame($status, Ad::withTrashed()->findOrFail($ad->id)->status);
        $this->assertSame($history + 1, DB::table('ad_status_history')->where('ad_id', $ad->id)->count());
    }
}
