<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Events\AdEdited;
use App\Modules\Ads\Events\AdPendingReview;
use App\Modules\Ads\Events\AdStatusChanged;
use App\Modules\Ads\Events\AdVisibilityChanged;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Ads\Support\AdValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §8.1 — US-E-08: the owner edits the FIELDS of a submitted ad. Locked
 * fields (brand/model/trim/year/calendar/condition) freeze at the first
 * submit (E-T21), the form carries row_version for the optimistic lock
 * (E-T22), a real change on an ACTIVE ad is one edit session of §8.1
 * (revision BEFORE, T12, audits, events, message — E-T23 with fields),
 * a change that is refused saves NOTHING (E-T25), a foreign ad is 404
 * (E-T26) and an edit without real changes changes nothing at all (E-T60).
 */
final class AdFieldEditTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
    }

    /** PUT /panel/ads/{ad} with the form's row_version. */
    protected function putAd(Ad $ad, array $fields, ?int $rowVersion = null): TestResponse
    {
        return $this->put("/panel/ads/{$ad->id}", $fields + [
            'row_version' => $rowVersion ?? (int) $ad->fresh()->row_version,
        ]);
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
    public function e_t21_locked_fields_cannot_change_after_the_first_submit(): void
    {
        $secondBrand = (int) DB::table('brands')->insertGetId([
            'name_fa' => 'کیا', 'name_en' => 'Kia', 'slug' => 'kia', 'is_active' => true,
        ]);
        $ad = $this->activeAd(3);
        $before = $ad->fresh();
        $this->assertNotNull($before->first_submitted_at);

        $this->putAd($ad, ['brand_id' => $secondBrand])
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHasErrors('brand_id');

        $fresh = $ad->fresh();
        $this->assertSame((int) $before->brand_id, (int) $fresh->brand_id);
        $this->assertSame(Ad::STATUS_ACTIVE, $fresh->status);
        $this->assertSame((int) $before->row_version, (int) $fresh->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
    }

    #[Test]
    public function e_t21_locked_fields_stay_editable_before_the_first_submit(): void
    {
        $secondBrand = (int) DB::table('brands')->insertGetId([
            'name_fa' => 'کیا', 'name_en' => 'Kia', 'slug' => 'kia', 'is_active' => true,
        ]);
        $ad = $this->draftAd();
        $this->assertNull($ad->fresh()->first_submitted_at);

        $this->putAd($ad, ['brand_id' => $secondBrand])->assertRedirect(route('panel.ads.edit', $ad->id));
        $this->assertSessionHasNoErrors();
        $this->assertSame($secondBrand, (int) $ad->fresh()->brand_id);
    }

    #[Test]
    public function e_t22_a_stale_row_version_is_refused_with_the_reload_message(): void
    {
        $ad = $this->activeAd(3);
        $before = $ad->fresh();

        $this->putAd($ad, ['price' => 900_000_000, 'price_type' => 'fixed'], $before->row_version - 1)
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHasErrors();

        $this->assertSame(__('ads.errors.stale_form'), session('errors')->getBag('default')->first());

        $fresh = $ad->fresh();
        $this->assertSame((int) $before->price, (int) $fresh->price);
        $this->assertSame(Ad::STATUS_ACTIVE, $fresh->status);
        $this->assertSame((int) $before->row_version, (int) $fresh->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
    }

    #[Test]
    public function e_t25_a_refused_change_saves_nothing_at_all(): void
    {
        $ad = $this->activeAd(3);
        $before = $ad->fresh();
        $statusChangesBefore = DB::table('audit_logs')->where('event_type', 'ad.status_changed')->count();
        $this->gate->violations = ['PHONE_IN_TEXT' => 'درج شماره تماس در توضیحات مجاز نیست.'];

        $this->putAd($ad, ['description' => 'تماس با ۰۹۱۲۱۲۳۴۵۶۷ برای جزئیات'])
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHasErrors('description');

        $fresh = $ad->fresh();
        $this->assertSame($before->description, $fresh->description);
        $this->assertSame(Ad::STATUS_ACTIVE, $fresh->status);
        $this->assertSame((int) $before->row_version, (int) $fresh->row_version);
        $this->assertNull($fresh->pending_since);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited']);
        $this->assertSame($statusChangesBefore, DB::table('audit_logs')->where('event_type', 'ad.status_changed')->count());
    }

    #[Test]
    public function e_t26_editing_another_users_ad_is_404(): void
    {
        $owner = $this->makeUser();
        $ad = $this->activeAd(2, $owner);
        $this->actingAs($this->user); // activeAd switched the acting user to the owner

        $this->putAd($ad, ['price' => 1])->assertNotFound();
        $this->assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status);
    }

    #[Test]
    public function e_t60_an_edit_without_real_changes_changes_nothing(): void
    {
        $ad = $this->activeAd(3);
        $before = $ad->fresh();
        $sameFields = $before->only(AdValidator::fields());

        $this->putAd($ad, $sameFields)
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status', __('ads.panel.no_change'));

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_ACTIVE, $fresh->status);
        $this->assertSame((int) $before->row_version, (int) $fresh->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited']);
    }

    #[Test]
    public function e_t23_a_real_field_edit_on_an_active_ad_is_one_edit_session(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->activeAd(3);
        $before = $ad->fresh();
        $images = $this->liveImages($ad);
        Event::fake([AdEdited::class, AdStatusChanged::class, AdVisibilityChanged::class, AdPendingReview::class]);

        $this->putAd($ad, ['price' => 850_000_000, 'price_type' => 'fixed', 'mileage' => 45_000])
            ->assertRedirect(route('panel.ads.preview', $ad->id))
            ->assertSessionHas('status', __('ads.panel.edited_review'));

        // T12: back in review, lifetime NOT renewed, row_version advanced once
        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $fresh->status);
        $this->assertSame('auto', $fresh->review_mode);
        $this->assertNotNull($fresh->pending_since);
        $this->assertSame($before->expires_at->toDateTimeString(), $fresh->expires_at->toDateTimeString());
        $this->assertSame((int) $before->row_version + 1, (int) $fresh->row_version);
        $this->assertSame(850_000_000, (int) $fresh->price);
        $this->assertSame(45_000, (int) $fresh->mileage);

        // §8.1 step 4: the revision carries the state BEFORE the change
        $revision = DB::table('ad_revisions')->where('ad_id', $ad->id)->where('kind', 'edit')->first();
        $this->assertNotNull($revision);
        $snapshot = json_decode((string) $revision->snapshot, true);
        $this->assertSame((int) $before->price, (int) $snapshot['price']);
        $this->assertSame((int) $before->mileage, (int) $snapshot['mileage']);
        $this->assertSame(array_map(static fn ($image): int => (int) $image->id, $images), $snapshot['image_ids']);
        $this->assertSame(['mileage', 'price'], json_decode((string) $revision->changed_fields, true)); // AdValidator::fields() order
        $this->assertSame(1, DB::table('ad_revisions')->count());

        // §8.1 step 7: ad.edited with the FIELD NAMES + one status_changed row
        $edited = DB::table('audit_logs')->where('event_type', 'ad.edited')->get();
        $this->assertCount(1, $edited);
        $this->assertSame('user', $edited[0]->actor_type);
        $this->assertSame($this->user->id, (int) $edited[0]->actor_id);
        $this->assertSame(['fields' => 'mileage,price'], json_decode((string) $edited[0]->meta, true));
        $this->assertDatabaseHas('ad_status_history', [
            'ad_id' => $ad->id, 'from_status' => Ad::STATUS_ACTIVE, 'to_status' => Ad::STATUS_PENDING_REVIEW,
            'actor_type' => 'user', 'rule_code' => 'EDIT',
        ]);

        Event::assertDispatched(AdEdited::class, fn (AdEdited $e): bool => $e->adId === (int) $ad->id && $e->fields === ['mileage', 'price']);
        Event::assertDispatched(AdVisibilityChanged::class, fn (AdVisibilityChanged $e): bool => $e->adId === (int) $ad->id && $e->becamePublic === false && $e->temporary === true);
        Event::assertDispatched(AdPendingReview::class, fn (AdPendingReview $e): bool => $e->adId === (int) $ad->id && $e->reason === 'edit');
        Event::assertDispatched(AdStatusChanged::class);
    }

    #[Test]
    public function a_rejected_ad_edits_unlocked_fields_without_a_review_session(): void
    {
        $ad = $this->rejectedAd(3);
        $before = $ad->fresh();

        $this->putAd($ad, ['mileage' => 77_777])
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHas('status');

        $fresh = $ad->fresh();
        $this->assertSame(Ad::STATUS_REJECTED, $fresh->status);
        $this->assertSame(77_777, (int) $fresh->mileage);
        $this->assertSame((int) $before->row_version + 1, (int) $fresh->row_version);
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited']);

        // the owner then resubmits: the full pipeline runs again (T2)
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
    }

    #[Test]
    public function e_t24_fields_cannot_be_edited_while_the_ad_waits_for_review(): void
    {
        $ad = $this->pendingAd(3);
        $before = $ad->fresh();

        $this->putAd($ad, ['price' => 123_456])->assertForbidden();
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status);
        $this->assertSame((int) $before->price, (int) $ad->fresh()->price);
    }

    #[Test]
    public function field_edit_is_403_for_every_list_only_status(): void
    {
        foreach ([Ad::STATUS_EXPIRED, Ad::STATUS_SOLD, Ad::STATUS_SUSPENDED] as $status) {
            $ad = $this->activeAd(2);
            if ($status === Ad::STATUS_EXPIRED) {
                AdStateMachine::transitionAndNotify($ad->fresh(), $status, 'system', null);
            } elseif ($status === Ad::STATUS_SOLD) {
                AdStateMachine::transitionAndNotify($ad->fresh(), $status, 'user', $this->user->id);
            } else {
                AdStateMachine::transitionAndNotify($ad->fresh(), $status, 'admin', 1, 'TEST', 'دلیل عمومی تست برای تعلیق آگهی');
            }
            $before = $ad->fresh();

            $this->putAd($ad, ['price' => 111])->assertForbidden();
            $this->assertSame($status, $ad->fresh()->status, $status);
            $this->assertSame((int) $before->price, (int) $ad->fresh()->price, $status);
        }
    }

    #[Test]
    public function a_soft_draft_save_keeps_working_and_unlocks_every_field(): void
    {
        $ad = $this->draftAd();
        $this->putAd($ad, ['description' => 'پیش‌نویس تازه', 'price' => 700_000_000, 'price_type' => 'fixed'])
            ->assertRedirect(route('panel.ads.edit', $ad->id))
            ->assertSessionHas('status');

        $this->assertSessionHasNoErrors();
        $this->assertSame('پیش‌نویس تازه', $ad->fresh()->description);
    }

    private function assertSessionHasNoErrors(): void
    {
        $errors = session('errors');
        $this->assertTrue($errors === null || $errors->getBag('default')->isEmpty(), (string) ($errors?->getBag('default')?->first() ?? ''));
    }
}
