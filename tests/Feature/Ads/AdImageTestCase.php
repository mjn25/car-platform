<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Console\ModeratePendingCommand;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdService;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Tests\Support\FakeGate;
use Tests\Support\ImageFixtures;
use Tests\TestCase;

/**
 * Common ground of the S5 image tests: the S4 ad fixtures (catalog rows,
 * terms, FakeGate, an owner who accepted the terms), an EMPTY public_media
 * disk and the three owner routes of E §13.1.
 */
abstract class AdImageTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeGate $gate;

    protected int $brandId;

    protected int $modelId;

    protected int $cityId = 1;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gate = new FakeGate;
        $this->app->bind(ModerationGate::class, fn () => $this->gate);
        Storage::fake('public_media');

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
        $this->setSetting('ads.min_images', 0);
        $this->user = $this->makeUser();
    }

    /**
     * POST /panel/ads/{ad}/images
     *
     * @param  list<UploadedFile>  $files
     */
    protected function upload(Ad $ad, array $files): TestResponse
    {
        return $this->post("/panel/ads/{$ad->id}/images", ['images' => $files]);
    }

    /** DELETE /panel/ads/{ad}/images/{image} */
    protected function removeImage(Ad $ad, int $imageId): TestResponse
    {
        return $this->delete("/panel/ads/{$ad->id}/images/{$imageId}");
    }

    /**
     * PATCH /panel/ads/{ad}/images/order
     *
     * @param  list<int>  $ids
     */
    protected function reorder(Ad $ad, array $ids): TestResponse
    {
        return $this->patch("/panel/ads/{$ad->id}/images/order", ['ids' => $ids]);
    }

    /**
     * The images of the ad that are not deleted, in display order.
     *
     * @return list<object>
     */
    protected function liveImages(Ad $ad): array
    {
        return DB::table('ad_images')
            ->where('ad_id', $ad->id)
            ->whereNull('deleted_at')
            ->orderBy('position')
            ->get()
            ->all();
    }

    /** @return list<int> */
    protected function positions(Ad $ad): array
    {
        return array_map(static fn (object $row): int => (int) $row->position, $this->liveImages($ad));
    }

    /** @return list<int> */
    protected function liveIds(Ad $ad): array
    {
        return array_map(static fn (object $row): int => (int) $row->id, $this->liveImages($ad));
    }

    /**
     * The messages shown for the refused files of the last upload.
     *
     * @return list<string>
     */
    protected function imageErrors(): array
    {
        return array_map(static fn (array $error): string => (string) $error['message'], session('image_errors', []));
    }

    protected function assertImageError(string $message): void
    {
        Assert::assertContains($message, $this->imageErrors());
    }

    protected function storedPath(string $path): string
    {
        return Storage::disk('public_media')->path($path);
    }

    /** @return array{0: int, 1: int} */
    protected function dimensions(string $path): array
    {
        $size = getimagesize($this->storedPath($path));
        Assert::assertNotFalse($size);

        return [(int) $size[0], (int) $size[1]];
    }

    /** The real type of a stored file, as PHP's getimagesize sees it. */
    protected function mimeOf(string $path): string
    {
        $size = getimagesize($this->storedPath($path));
        Assert::assertNotFalse($size);

        return (string) $size['mime'];
    }

    /**
     * The colour at one pixel of a stored WebP/JPEG file.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    protected static function pixel(string $path, int $x, int $y): array
    {
        $image = str_ends_with($path, '.webp') ? imagecreatefromwebp($path) : imagecreatefromjpeg($path);
        Assert::assertInstanceOf(\GdImage::class, $image);
        $colour = imagecolorat($image, $x, $y);
        imagedestroy($image);

        return [($colour >> 16) & 0xFF, ($colour >> 8) & 0xFF, $colour & 0xFF];
    }

    protected function setSetting(string $key, mixed $value): void
    {
        // the documented write path (A §4.6) — also clears the cache
        Settings::set($key, $value, null, 'تنظیم مقدار آزمایشی برای این تست');
    }

    /** A complete draft (every required field filled). */
    protected function draftAd(?User $owner = null): Ad
    {
        $owner ??= $this->user;
        $ad = AdService::createDraft($owner);
        AdService::saveDraft($ad, $owner->id, [
            'brand_id' => $this->brandId, 'model_id' => $this->modelId,
            'year' => 1404, 'year_calendar' => 'jalali', 'condition' => 'used',
            'city_id' => $this->cityId, 'mileage' => 85000, 'fuel_type' => 'petrol',
            'gearbox' => 'manual', 'body_condition' => 'unpainted',
            'sale_type' => 'cash', 'price_type' => 'fixed', 'price' => 450000000,
            'description' => 'خودروی تمیز، بدون رنگ، لاستیک‌ها نو.',
        ]);

        return $ad->fresh();
    }

    /**
     * A published ad: pictures uploaded while draft, submitted, approved by
     * the moderation job (the FakeGate approves by default).
     */
    protected function activeAd(int $images = 2, ?User $owner = null): Ad
    {
        $owner ??= $this->user;
        $this->actingAs($owner);
        $ad = $this->draftAd($owner);
        $this->upload($ad, array_map(
            static fn (int $i): UploadedFile => ImageFixtures::upload($i === 1 ? 'car-640x480.jpg' : 'car-640x480.png'),
            range(1, $images),
        ))->assertRedirect();
        $this->assertCount($images, $this->liveImages($ad));
        $this->post("/panel/ads/{$ad->id}/submit")->assertRedirect();
        $this->artisan(ModeratePendingCommand::class)->assertSuccessful();
        Assert::assertSame(Ad::STATUS_ACTIVE, $ad->fresh()->status);

        return $ad->fresh();
    }

    protected function makeUser(string $status = 'active'): User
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
