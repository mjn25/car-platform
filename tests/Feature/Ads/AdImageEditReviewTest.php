<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Events\AdEdited;
use App\Modules\Ads\Events\AdPendingReview;
use App\Modules\Ads\Events\AdStatusChanged;
use App\Modules\Ads\Events\AdVisibilityChanged;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §8.1 (the image sentence) — US-E-24: upload, delete and reorder on a
 * PUBLISHED ad are one edit session: revision(kind=edit) with the BEFORE
 * snapshot, T12 back to pending_review, ad.edited + ad.status_changed
 * audits, the events, the message — and expires_at untouched (E-T23).
 * A request that changes nothing starts no review.
 */
final class AdImageEditReviewTest extends AdImageTestCase
{
    public static function imageEdits(): array
    {
        return [
            'upload' => ['upload'],
            'delete' => ['delete'],
            'reorder' => ['reorder'],
        ];
    }

    #[DataProvider('imageEdits')]
    public function e_t23_an_image_change_on_a_published_ad_sends_it_back_to_review(string $edit): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->activeAd(3);
        $before = $ad->fresh();
        [$a, $b, $c] = $this->liveImages($ad);
        Event::fake([AdEdited::class, AdStatusChanged::class, AdVisibilityChanged::class, AdPendingReview::class]);

        $this->apply($edit, $ad, [$a, $b, $c])
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status');

        // T12: back in review, the lifetime NOT renewed
        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status);
        $this->assertSame('auto', $fresh->review_mode); // ads.moderation_mode = auto_then_manual
        $this->assertNotNull($fresh->pending_since);
        $this->assertSame($before->expires_at->toDateTimeString(), $fresh->expires_at->toDateTimeString());
        $this->assertGreaterThan($before->row_version, $fresh->row_version);
        $this->assertSame($before->first_published_at->toDateTimeString(), $fresh->first_published_at->toDateTimeString());
        $this->assertSame($before->last_activated_at->toDateTimeString(), $fresh->last_activated_at->toDateTimeString());
        $this->assertSame($before->first_submitted_at->toDateTimeString(), $fresh->first_submitted_at->toDateTimeString());
        $this->assertSame($before->title, $fresh->title);

        // §8.1 step 4: the revision carries the state BEFORE the change
        $revision = DB::table('ad_revisions')->where('ad_id', $ad->id)->where('kind', 'edit')->first();
        $this->assertNotNull($revision);
        $this->assertSame('user', $revision->changed_by_type);
        $this->assertSame($this->user->id, (int) $revision->changed_by_id);
        $snapshot = json_decode((string) $revision->snapshot, true);
        $this->assertSame([$a->id, $b->id, $c->id], $snapshot['image_ids']);
        $this->assertSame((int) $before->price, (int) $snapshot['price']);
        $this->assertSame($before->description, $snapshot['description']);
        $this->assertSame(['images'], json_decode((string) $revision->changed_fields, true));
        $this->assertSame(1, DB::table('ad_revisions')->count());

        // §8.1 step 7: ad.edited (field NAMES only) + ad.status_changed + one history row
        $edited = DB::table('audit_logs')->where('event_type', 'ad.edited')->get();
        $this->assertCount(1, $edited);
        $this->assertSame('user', $edited[0]->actor_type);
        $this->assertSame($this->user->id, (int) $edited[0]->actor_id);
        $this->assertSame('ad', $edited[0]->subject_type);
        $this->assertSame($ad->id, (int) $edited[0]->subject_id);
        $this->assertSame(['fields' => 'images'], json_decode((string) $edited[0]->meta, true));
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.status_changed', 'subject_id' => $ad->id]);
        $this->assertDatabaseHas('ad_status_history', [
            'ad_id' => $ad->id, 'from_status' => Ad::STATUS_ACTIVE, 'to_status' => Ad::STATUS_PENDING_REVIEW,
            'actor_type' => 'user', 'actor_id' => $this->user->id, 'rule_code' => 'EDIT',
        ]);

        // §8.1 step 8 / §12: the message and the events (after commit)
        $this->assertSame(__('ads.panel.edited_review'), session('status'));
        Event::assertDispatched(AdEdited::class, fn (AdEdited $event): bool => $event->adId === (int) $ad->id && $event->fields === ['images']);
        Event::assertDispatched(AdVisibilityChanged::class, fn (AdVisibilityChanged $event): bool => $event->adId === (int) $ad->id && ! $event->becamePublic && $event->temporary);
        Event::assertDispatched(AdStatusChanged::class, fn (AdStatusChanged $event): bool => $event->adId === (int) $ad->id
            && $event->from === Ad::STATUS_ACTIVE && $event->to === Ad::STATUS_PENDING_REVIEW && $event->actor === 'user' && $event->rule === 'EDIT');
        Event::assertDispatched(AdPendingReview::class, fn (AdPendingReview $event): bool => $event->adId === (int) $ad->id && $event->reviewMode === 'auto' && $event->reason === 'edit');

        // and it is out of the public results at once
        $this->assertNotContains($ad->id, Ad::public()->pluck('id')->all());
    }

    #[Test]
    public function after_the_change_the_ad_is_read_only_until_it_is_reviewed(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->activeAd(2);
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('car-640x480.webp')])->assertRedirect();
        $this->assertSame([1, 2, 3], $this->positions($ad));

        $this->removeImage($ad, $this->liveImages($ad)[0]->id)->assertForbidden(); // pending_review now: read-only (E-T24)
    }

    #[Test]
    public function a_request_in_which_every_file_fails_changes_nothing_on_a_published_ad(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->activeAd(2);
        $before = $ad->fresh();
        $history = DB::table('ad_status_history')->where('ad_id', $ad->id)->count();
        $this->actingAs($this->user);

        $this->upload($ad, [
            ImageFixtures::upload('shell-as-jpg.jpg', 'a.jpg', 'image/jpeg'),
            ImageFixtures::upload('small-300x200.png'),
        ])->assertRedirect();

        $this->assertCount(2, $this->imageErrors());
        $this->assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status); // no real change → no T12
        $this->assertSame($before->row_version, $ad->fresh()->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertSame($history, DB::table('ad_status_history')->where('ad_id', $ad->id)->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited', 'subject_id' => $ad->id]);
        $this->assertContains($ad->id, Ad::public()->pluck('id')->all());
    }

    #[Test]
    public function an_unchanged_order_on_a_published_ad_starts_no_review(): void
    {
        $ad = $this->activeAd(2);
        $before = $ad->fresh();
        $this->actingAs($this->user);

        $this->reorder($ad, $this->liveIds($ad))
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status');

        $this->assertSame(__('ads.panel.no_change'), session('status')); // §8.1 step 3
        $this->assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status);
        $this->assertSame($before->row_version, $ad->fresh()->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited', 'subject_id' => $ad->id]);
        $this->assertContains($ad->id, Ad::public()->pluck('id')->all());
    }

    #[Test]
    public function pictures_of_a_rejected_ad_change_without_a_revision(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->draftAd();
        $this->actingAs($this->user);
        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        AdStateMachine::transitionAndNotify($ad, Ad::STATUS_REJECTED, 'admin', 1, 'TEST', 'دلیل عمومی تست برای رد کردن این آگهی'); // T4
        $before = $ad->fresh();

        // rejected: editable again; the review comes with the resubmission (E-T19), not here
        $this->upload($ad, [ImageFixtures::upload('car-640x480.webp')])
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status');
        $this->assertSame(__('ads.images.added', ['n' => 1]), session('status'));
        $this->assertSame([1, 2, 3], $this->positions($ad));
        $this->assertSame(Ad::STATUS_REJECTED, $ad->fresh()->status);
        $this->assertSame($before->row_version, $ad->fresh()->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited', 'subject_id' => $ad->id]);
    }

    /**
     * @param  list<object>  $images
     */
    private function apply(string $edit, Ad $ad, array $images): TestResponse
    {
        return match ($edit) {
            'upload' => $this->upload($ad, [ImageFixtures::upload('car-640x480.webp')]),
            'delete' => $this->removeImage($ad, $images[0]->id),
            'reorder' => $this->reorder($ad, [$images[2]->id, $images[0]->id, $images[1]->id]),
        };
    }
}
