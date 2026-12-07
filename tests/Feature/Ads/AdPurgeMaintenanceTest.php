<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdPublicResource;
use App\Modules\Ads\Support\AdPurger;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §9.4/§10/§11 — the retention machinery. The 24-month AdPurger removes
 * everything about an aged non-active ad EXCEPT the status history and the
 * audit trail (E-T42), a file error never stops it and sweep-orphans picks
 * up the leftovers (E-T43); cleanup-drafts lapses only stale drafts (T13,
 * E-T44); purge-images physically removes the files of an aged personal
 * ad's pictures while the rows stay (E-T45); AdPublicResource is a strict
 * allow-list (E-T46) and no non-active state leaks into public queries
 * (E-T48); a regular user never reaches the admin panel (E-T47).
 */
final class AdPurgeMaintenanceTest extends AdImageTestCase
{
    /** A real image pair on the (fake) public_media disk, via the pipeline. */
    protected function adWithRealImages(?User $owner = null): Ad
    {
        $this->actingAs($owner ?? $this->user);
        $ad = $this->draftAd($owner);
        foreach (range(1, 2) as $i) {
            $this->upload($ad, [ImageFixtures::upload($i === 1 ? 'car-640x480.jpg' : 'car-640x480.png')])->assertRedirect();
        }
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();

        return $ad->fresh();
    }

    /** Force a non-active state with an aged retention anchor. */
    protected function ageAd(Ad $ad, int $monthsOld, string $status = Ad::STATUS_EXPIRED): Ad
    {
        DB::table('ads')->where('id', $ad->id)->update([
            'status' => $status,
            'ended_at' => TehranClock::now()->utc()->subMonths($monthsOld),
            'retention_anchor_at' => TehranClock::now()->utc()->subMonths($monthsOld),
        ]);

        return $ad->fresh();
    }

    protected function imagePathsOf(Ad $ad): array
    {
        $paths = [];
        foreach (DB::table('ad_images')->where('ad_id', $ad->id)->whereNull('deleted_at')->get() as $image) {
            foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
                $paths[] = (string) $image->{$column};
            }
        }

        return $paths;
    }

    #[Test]
    public function e_t42_the_purger_only_removes_fully_aged_ads(): void
    {
        $aged = $this->ageAd($this->adWithRealImages(), 25);
        $fresh = $this->ageAd($this->adWithRealImages(), 23);
        $held = $this->ageAd($this->adWithRealImages(), 25);
        DB::table('legal_holds')->insert(['subject_type' => 'ad', 'subject_id' => $held->id, 'reason' => 'matter 1404/123', 'created_at' => now('UTC')]);
        $active = $this->adWithRealImages();
        DB::table('ads')->where('id', $active->id)->update(['status' => Ad::STATUS_ACTIVE, 'expires_at' => TehranClock::now()->utc()->addDays(5), 'retention_anchor_at' => null]);
        $pending = $this->adWithRealImages(); // pending_review keeps no anchor

        $this->assertTrue(AdPurger::purge($aged));
        $this->assertFalse(AdPurger::purge($fresh));
        $this->assertFalse(AdPurger::purge($held));
        $this->assertFalse(AdPurger::purge($active));
        $this->assertFalse(AdPurger::purge($pending));

        // the aged ad is gone EVERYWHERE except the status history
        $this->assertNull(DB::table('ads')->where('id', $aged->id)->first());
        $this->assertSame(0, DB::table('ad_images')->where('ad_id', $aged->id)->count());
        $this->assertSame(0, DB::table('ad_revisions')->where('ad_id', $aged->id)->count());
        $this->assertSame(0, DB::table('ad_bumps')->where('ad_id', $aged->id)->count());
        foreach ($this->imagePathsOf($aged) as $path) {
            $this->assertFalse(Storage::disk('public_media')->exists($path));
        }
        $this->assertGreaterThan(0, DB::table('ad_status_history')->where('ad_id', $aged->id)->count());
        $purged = DB::table('audit_logs')->where('event_type', 'ad.purged')->where('subject_id', $aged->id)->first();
        $this->assertNotNull($purged);
        $meta = json_decode((string) $purged->meta, true);
        $this->assertEmpty($meta); // ONLY the ids — no ad text

        // everything else survived untouched
        foreach ([$fresh, $held, $active, $pending] as $kept) {
            $this->assertNotNull(DB::table('ads')->where('id', $kept->id)->first());
        }
        $this->assertSame(2, DB::table('ad_images')->where('ad_id', $fresh->id)->count());

        // the batch sweep agrees with the single purge
        $aged2 = $this->ageAd($this->adWithRealImages(), 30);
        $count = AdPurger::purgeEligible();
        $this->assertSame(1, $count);
        $this->assertNull(DB::table('ads')->where('id', $aged2->id)->first());
    }

    #[Test]
    public function e_t43_a_missing_file_does_not_stop_the_purge(): void
    {
        $ad = $this->ageAd($this->adWithRealImages(), 25);
        $paths = $this->imagePathsOf($ad);
        Storage::disk('public_media')->delete($paths[0]); // one file is already gone

        $this->assertTrue(AdPurger::purge($ad));
        $this->assertNull(DB::table('ads')->where('id', $ad->id)->first());
        foreach ($paths as $path) {
            $this->assertFalse(Storage::disk('public_media')->exists($path));
        }
    }

    #[Test]
    public function ads_cleanup_drafts_lapses_only_stale_drafts(): void
    {
        $this->actingAs($this->user);
        $stale = $this->draftAd();
        $recent = $this->draftAd();
        DB::table('ads')->where('id', $stale->id)->update(['updated_at' => TehranClock::now()->utc()->subDays(31)]);
        $active = $this->adWithRealImages();
        DB::table('ads')->where('id', $active->id)->update(['status' => Ad::STATUS_ACTIVE, 'expires_at' => TehranClock::now()->utc()->addDays(5)]);

        $this->artisan('ads:cleanup-drafts')->assertSuccessful();

        $this->assertSame(Ad::STATUS_DELETED, (string) $stale->fresh()->status);
        $this->assertNotNull($stale->fresh()->retention_anchor_at);
        $this->assertDatabaseHas('ad_status_history', ['ad_id' => $stale->id, 'to_status' => Ad::STATUS_DELETED, 'actor_type' => 'system']);
        $this->assertSame(Ad::STATUS_DRAFT, (string) $recent->fresh()->status);
        $this->assertSame(Ad::STATUS_ACTIVE, (string) $active->fresh()->status);
    }

    #[Test]
    public function ads_purge_images_removes_files_of_aged_personal_ads_only(): void
    {
        $aged = $this->ageAd($this->adWithRealImages(), 0);
        // anchor 40 days ago — older than retention.personal_image_days (30)
        DB::table('ads')->where('id', $aged->id)->update(['retention_anchor_at' => TehranClock::now()->utc()->subDays(40)]);
        $recent = $this->ageAd($this->adWithRealImages(), 0);
        DB::table('ads')->where('id', $recent->id)->update(['retention_anchor_at' => TehranClock::now()->utc()->subDays(5)]);

        // a DEALER ad keeps its images until the 24-month purge
        $dealerUser = $this->makeUser();
        DB::table('users')->where('id', $dealerUser->id)->update(['type' => 'dealer']);
        $dealerAd = $this->adWithRealImages($dealerUser);
        $dealerAd = $this->ageAd($dealerAd, 0);
        DB::table('ads')->where('id', $dealerAd->id)->update(['retention_anchor_at' => TehranClock::now()->utc()->subDays(40)]);

        $agedPaths = $this->imagePathsOf($aged);
        $this->artisan('ads:purge-images')->assertSuccessful();

        foreach ($agedPaths as $path) {
            $this->assertFalse(Storage::disk('public_media')->exists($path));
        }
        // the rows STAY (deleted_at), only the files go
        $this->assertSame(2, DB::table('ad_images')->where('ad_id', $aged->id)->count());
        $this->assertSame(2, DB::table('ad_images')->where('ad_id', $aged->id)->whereNotNull('deleted_at')->count());
        $this->assertNotNull(DB::table('ads')->where('id', $aged->id)->first());

        foreach ($this->imagePathsOf($recent) as $path) {
            $this->assertTrue(Storage::disk('public_media')->exists($path));
        }
        foreach ($this->imagePathsOf($dealerAd) as $path) {
            $this->assertTrue(Storage::disk('public_media')->exists($path));
        }
    }

    #[Test]
    public function ads_sweep_orphans_removes_only_old_unreferenced_files(): void
    {
        $ad = $this->adWithRealImages();
        $referenced = $this->imagePathsOf($ad)[0];
        $freshOrphan = 'ads/orphans/fresh-'.uniqid().'.webp';
        $oldOrphan = 'ads/orphans/old-'.uniqid().'.webp';
        Storage::disk('public_media')->put($freshOrphan, 'x');
        Storage::disk('public_media')->put($oldOrphan, 'x');
        touch(Storage::disk('public_media')->path($oldOrphan), time() - 25 * 3600);

        $this->artisan('ads:sweep-orphans')->assertSuccessful();

        $this->assertFalse(Storage::disk('public_media')->exists($oldOrphan));
        $this->assertTrue(Storage::disk('public_media')->exists($freshOrphan));
        $this->assertTrue(Storage::disk('public_media')->exists($referenced));
    }

    #[Test]
    public function e_t46_the_public_resource_is_a_strict_allow_list(): void
    {
        $ad = $this->adWithRealImages();
        DB::table('ads')->where('id', $ad->id)->update([
            'status' => Ad::STATUS_ACTIVE,
            'expires_at' => TehranClock::now()->utc()->addDays(5),
            'contact_phone' => '09121234567',
            'admin_note' => 'یادداشت محرمانه ادمین روی این آگهی',
            'reject_reason_public' => 'دلیل عمومی رد که نباید بیرون بیفتد',
            'reject_reason_internal' => 'دلیل داخلی محرمانه',
        ]);

        $resource = AdPublicResource::from(Ad::query()->findOrFail($ad->id));
        $keys = array_keys($resource);

        // E §13.3: the allow-list, compared key by key — nothing extra
        // (S14: badges/pinned joined the surface per M §7.2/M-T17)
        $this->assertSame([
            'id', 'slug', 'title', 'description', 'brand', 'model', 'trim',
            'year', 'year_calendar', 'condition', 'city', 'mileage', 'color',
            'fuel_type', 'gearbox', 'body_condition', 'sale_type', 'price_type',
            'price', 'down_payment', 'installment_count', 'installment_amount',
            'images', 'badges', 'pinned', 'first_published_at',
            'last_activated_at', 'bumped_at', 'seller',
        ], $keys);
        $this->assertArrayNotHasKey('contact_phone', $resource);
        $this->assertArrayNotHasKey('admin_note', $resource);
        $this->assertArrayNotHasKey('reject_reason_public', $resource);
        $this->assertArrayNotHasKey('reject_reason_internal', $resource);
        $this->assertArrayNotHasKey('user_id', $resource);
        $this->assertSame(2, count($resource['images']));
        $this->assertSame('personal', $resource['seller']['type']);
        $this->assertSame('پژو', $resource['brand']);
        $this->assertSame('۲۰۶', $resource['model']);
        $this->assertFalse($resource['seller']['is_verified']); // the fixture user is unverified
        $this->assertSame('کاربر آزمون', $resource['seller']['display_name']);
    }

    #[Test]
    public function e_t48_no_non_active_state_leaks_into_public_queries(): void
    {
        $this->actingAs($this->user);
        $draft = $this->draftAd();
        $pending = $this->adWithRealImages(); // pending_review
        $rejected = $this->adWithRealImages();
        DB::table('ads')->where('id', $rejected->id)->update([
            'status' => Ad::STATUS_REJECTED,
            'reject_reason_public' => 'دلیل عمومی رد',
            'retention_anchor_at' => TehranClock::now()->utc(),
        ]);

        foreach ([$draft, $pending, $rejected] as $hidden) {
            $this->assertSame(0, Ad::query()->public()->where('id', $hidden->id)->count());
            $this->assertSame(0, Ad::query()->public()->where('id', $hidden->id)->whereNull('deleted_at')->count());
        }
    }

    #[Test]
    public function e_t47_a_regular_user_never_reaches_the_admin_panel(): void
    {
        $this->actingAs($this->user);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/ads')->assertForbidden();
        $this->get('/admin/ads/review')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();

        // and the ADMIN console command surface stays code-only: no HTTP
        // equivalent of the purger exists for a user to hit
        $this->assertSame(0, DB::table('audit_logs')->where('event_type', 'ad.purged')->count());
    }
}
