<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\ImageCapabilities;
use App\Modules\Core\Support\Settings\Settings;
use finfo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ImageFixtures;

/**
 * E §9.1 — US-E-03: the upload pipeline, file by file: PHP error, size,
 * real type (finfo), dimensions and the pixel ceiling BEFORE the decode,
 * full re-encode with EXIF rotation and without metadata, WebP (+ medium,
 * thumb), random names, sha256, the ad_images row and the audit row.
 * E-T27..E-T31 and SEC-T39/T40/T42/T43/T44.
 */
final class AdImageUploadTest extends AdImageTestCase
{
    public static function encoders(): array
    {
        return [
            'WebP (GD with WebP)' => [true],
            'JPEG fallback (GD without WebP)' => [false],
        ];
    }

    public static function activeContent(): array
    {
        return [
            'svg' => ['evil.svg'],
            'html' => ['evil.html'],
            'phtml' => ['evil.phtml'],
        ];
    }

    public static function hostileNames(): array
    {
        return [
            'parent directory' => ['../../x.jpg'],
            'windows parent directory' => ['..\\..\\evil.php.jpg'],
            'double extension' => ['shell.php.jpg'],
            'persian name' => ['تصویر خودرو.JPG'],
            'nul byte' => ["photo\0.jpg"],
        ];
    }

    #[Test]
    public function e_t27_a_php_file_named_jpg_with_a_fake_mime_is_rejected(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        // the name and the client MIME say "jpg"; the bytes are PHP
        $this->upload($ad, [ImageFixtures::upload('shell-as-jpg.jpg', 'a.jpg', 'image/jpeg')])
            ->assertRedirect(route('panel.ads.edit', $ad->id));

        $this->assertSame(0, DB::table('ad_images')->count());
        $this->assertSame([], Storage::disk('public_media')->allFiles());
        $this->assertImageError(__('ads.images.type_not_allowed'));
    }

    #[Test]
    public function e_t30_a_300x200_image_is_rejected_and_a_real_png_becomes_webp(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        // 300×200 is under ads.image.min_width/min_height (640×480)
        $this->upload($ad, [ImageFixtures::upload('small-300x200.png')])->assertRedirect();
        $this->assertSame(0, DB::table('ad_images')->count());
        $this->assertImageError(__('ads.images.too_small', ['width' => 640, 'height' => 480]));

        // a real PNG is accepted and stored as WebP
        $this->upload($ad, [ImageFixtures::upload('car-640x480.png')])->assertRedirect();
        $row = $this->liveImages($ad)[0];
        $this->assertSame(640, (int) $row->width);
        $this->assertSame(480, (int) $row->height);
        $this->assertSame('image/webp', (new finfo(FILEINFO_MIME_TYPE))->file($this->storedPath($row->path_original)));
        $this->assertSame('image/webp', $this->mimeOf($row->path_original));
    }

    #[Test]
    public function e_t31_output_names_are_random_40_hex_and_three_versions_are_stored(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg')])->assertRedirect(route('panel.ads.edit', $ad->id));

        $row = $this->liveImages($ad)[0];
        $this->assertMatchesRegularExpression('#^ads/\d{2}/\d{2}/[0-9a-f]{40}\.webp$#', (string) $row->path_original);
        $basename = basename((string) $row->path_original, '.webp');
        $this->assertSame($basename.'_m.webp', basename((string) $row->path_medium));
        $this->assertSame($basename.'_t.webp', basename((string) $row->path_thumb));
        $this->assertSame(dirname((string) $row->path_original), dirname((string) $row->path_thumb));

        $disk = Storage::disk('public_media');
        foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
            $disk->assertExists($row->{$column});
        }
        $this->assertCount(3, $disk->allFiles());
        $this->assertSame([640, 480], $this->dimensions($row->path_original));
        $this->assertSame([640, 480], $this->dimensions($row->path_medium)); // narrower than 800: never upscaled
        $this->assertSame([400, 300], $this->dimensions($row->path_thumb));

        // the row describes the stored original
        $this->assertSame('public_media', $row->disk);
        $this->assertSame(hash_file('sha256', $this->storedPath($row->path_original)), $row->sha256);
        $this->assertSame(filesize($this->storedPath($row->path_original)), (int) $row->size_bytes);
        $this->assertSame(1, (int) $row->position);

        // the same input again: another random name, the next position
        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg')])->assertRedirect();
        $second = $this->liveImages($ad)[1];
        $this->assertNotSame($row->path_original, $second->path_original);
        $this->assertSame(2, (int) $second->position);

        // E §9.1 step 11: one audit row per stored image, carrying image_id only
        $audits = DB::table('audit_logs')->where('event_type', 'ad.image_added')->orderBy('id')->get();
        $this->assertCount(2, $audits);
        $this->assertSame(['image_id' => (int) $row->id], json_decode((string) $audits[0]->meta, true));
        $this->assertSame('user', $audits[0]->actor_type);
        $this->assertSame($this->user->id, (int) $audits[0]->actor_id);
        $this->assertSame($ad->id, (int) $audits[0]->subject_id);
    }

    #[Test]
    public function a_wide_image_is_downscaled_to_max_output_width_and_the_variants_keep_the_ratio(): void
    {
        $this->assertSame(1600, (int) Settings::get('ads.image.max_output_width'));
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::wideJpeg(2000, 1125)])->assertRedirect();

        $row = $this->liveImages($ad)[0];
        $this->assertSame([1600, 900], [(int) $row->width, (int) $row->height]);
        $this->assertSame([1600, 900], $this->dimensions($row->path_original));
        $this->assertSame([800, 450], $this->dimensions($row->path_medium));
        $this->assertSame([400, 225], $this->dimensions($row->path_thumb));
    }

    #[DataProvider('encoders')]
    public function e_t28_the_exif_orientation_is_applied_and_the_metadata_is_dropped(bool $webp): void
    {
        $this->bindCapabilities(webpEncode: $webp);
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('exif-orientation6-gps.jpg')])->assertRedirect();

        $row = $this->liveImages($ad)[0];
        // orientation 6: the stored top row is the visual RIGHT side → turned 90° clockwise
        $this->assertSame([480, 640], [(int) $row->width, (int) $row->height]);
        $this->assertSame([480, 640], $this->dimensions($row->path_original));
        $this->assertSame([480, 640], $this->dimensions($row->path_medium));
        $this->assertSame([400, 533], $this->dimensions($row->path_thumb));

        // the fixture has a RED block in its stored top-left corner and a YELLOW one bottom-left
        $path = $this->storedPath($row->path_original);
        $topRight = self::pixel($path, 440, 40);
        $topLeft = self::pixel($path, 40, 40);
        $this->assertGreaterThan(180, $topRight[0], 'red channel of the top-right block');
        $this->assertLessThan(110, $topRight[1]);
        $this->assertLessThan(110, $topRight[2]);
        $this->assertGreaterThan(180, $topLeft[0], 'red channel of the top-left block');
        $this->assertGreaterThan(150, $topLeft[1]);
        $this->assertLessThan(110, $topLeft[2]);

        // no EXIF is written into a fresh encoding
        $this->assertFalse(@exif_read_data($path));
        $this->assertSame($webp ? 'image/webp' : 'image/jpeg', (new finfo(FILEINFO_MIME_TYPE))->file($path));
        $this->assertStringEndsWith($webp ? '.webp' : '.jpg', (string) $row->path_original);
    }

    #[DataProvider('encoders')]
    public function sec_t44_no_output_keeps_the_gps_position_or_any_exif(bool $webp): void
    {
        $this->bindCapabilities(webpEncode: $webp);
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('exif-orientation6-gps.jpg')])->assertRedirect();

        $row = $this->liveImages($ad)[0];
        foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
            $bytes = (string) file_get_contents($this->storedPath($row->{$column}));

            $this->assertStringNotContainsString('Exif', $bytes);
            $this->assertStringNotContainsString('http://ns.adobe.com/xap/1.0/', $bytes); // XMP
            // the TIFF rationals of the fixture's position (35° N, 51° E), numerator and denominator
            $this->assertStringNotContainsString(pack('V2', 35, 1), $bytes);
            $this->assertStringNotContainsString(pack('V2', 51, 1), $bytes);
        }
    }

    #[Test]
    public function e_t29_images_over_max_pixels_are_rejected_before_the_decode(): void
    {
        $this->assertSame(16_000_000, (int) Settings::get('ads.image.max_pixels'));
        $message = __('ads.images.too_many_pixels');
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        gc_collect_cycles();
        $peak = memory_get_peak_usage();

        // one pixel column over the ceiling: 4001 × 4000 = 16,004,000 px
        $this->upload($ad, [ImageFixtures::flatJpeg(4001, 4000)])->assertRedirect();
        $this->assertImageError($message);
        // 8000 × 8000 = 64 MP = 192 MB decoded: impossible under the 128 MB limit of the test process
        $this->upload($ad, [ImageFixtures::flatJpeg(8000, 8000)])->assertRedirect();
        $this->assertImageError($message);
        $this->assertSame(0, DB::table('ad_images')->count());
        $this->assertSame([], Storage::disk('public_media')->allFiles());
        $this->assertLessThan($peak + 16 * 1024 * 1024, memory_get_peak_usage());

        // exactly at the ceiling is allowed: 4000 × 4000 = 16,000,000 px
        $this->upload($ad, [ImageFixtures::flatJpeg(4000, 4000)])->assertRedirect();
        $this->assertSame([], $this->imageErrors());
        $row = $this->liveImages($ad)[0];
        $this->assertSame([1600, 1600], $this->dimensions($row->path_original));
    }

    #[Test]
    public function sec_t43_a_pixel_bomb_and_a_fake_dimension_header_are_refused_without_a_memory_jump(): void
    {
        $message = __('ads.images.too_many_pixels');
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        gc_collect_cycles();
        $peak = memory_get_peak_usage();

        // a header that declares 8000×8000 but carries no picture at all
        $this->upload($ad, [ImageFixtures::upload('fake-8000x8000.jpg', 'bomb.jpg', 'image/jpeg')])->assertRedirect();
        $this->assertImageError($message);
        // a REAL 8000×8000 picture: finfo, getimagesize and the decoder would all agree
        $this->upload($ad, [ImageFixtures::flatJpeg(8000, 8000)])->assertRedirect();
        $this->assertImageError($message);

        $this->assertSame(0, DB::table('ad_images')->count());
        $this->assertSame([], Storage::disk('public_media')->allFiles());
        $this->assertLessThan($peak + 16 * 1024 * 1024, memory_get_peak_usage());
    }

    #[Test]
    public function sec_t40_a_polyglot_jpeg_is_stored_without_its_payload(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        // a valid JPEG with a PHP payload (see the fixture generator) glued after its EOI
        $this->upload($ad, [ImageFixtures::upload('polyglot.jpg')])->assertRedirect();

        $this->assertCount(1, $this->liveImages($ad));
        $files = Storage::disk('public_media')->allFiles();
        $this->assertCount(3, $files);
        foreach ($files as $file) {
            $bytes = (string) file_get_contents($this->storedPath($file));

            $this->assertStringEndsWith('.webp', $file);
            $this->assertStringNotContainsString('PWNED', $bytes);
            $this->assertDoesNotMatchRegularExpression('/<\?php|<\?=|<script/i', $bytes);
            $this->assertSame('image/webp', (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes));
            $this->assertSame('image/webp', $this->mimeOf($file));
        }
        // what is stored is a fresh WebP encoding, not the uploaded bytes
        $stored = (string) file_get_contents($this->storedPath($this->liveImages($ad)[0]->path_original));
        $this->assertStringStartsWith('RIFF', $stored);
        $this->assertStringEndsWith('WEBP', substr($stored, 0, 12));
        $this->assertSame((int) $this->liveImages($ad)[0]->size_bytes, strlen($stored));
    }

    #[DataProvider('activeContent')]
    public function sec_t41_svg_html_and_phtml_uploads_are_rejected(string $fixture): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload($fixture, 'photo.jpg', 'image/jpeg')])->assertRedirect();

        $this->assertSame(0, DB::table('ad_images')->count());
        $this->assertSame([], Storage::disk('public_media')->allFiles());
        $this->assertImageError(__('ads.images.type_not_allowed'));
    }

    #[DataProvider('hostileNames')]
    public function sec_t42_the_client_file_name_is_never_used_for_the_stored_path(string $clientName): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('car-640x480.jpg', $clientName)])->assertRedirect();

        $row = $this->liveImages($ad)[0];
        $this->assertMatchesRegularExpression('#^ads/\d{2}/\d{2}/[0-9a-f]{40}\.webp$#', (string) $row->path_original);
        foreach (Storage::disk('public_media')->allFiles() as $file) {
            $this->assertMatchesRegularExpression('#^ads/\d{2}/\d{2}/[0-9a-f]{40}(_m|_t)?\.webp$#', $file);
        }
    }

    #[Test]
    public function the_size_limit_is_ads_image_max_mb_in_bytes_applied_inclusively(): void
    {
        $maxMb = (int) Settings::get('ads.image.max_mb'); // 4
        $this->assertSame(4, $maxMb);
        $limit = $maxMb * 1024 * 1024;
        $tooLarge = __('ads.images.too_large', ['max' => $maxMb]);
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        // exactly the limit is allowed
        $this->upload($ad, [ImageFixtures::paddedJpeg($limit)])->assertRedirect();
        $this->assertCount(1, $this->liveImages($ad));
        // one byte more is refused — by the size check, before anything is read
        $this->upload($ad, [ImageFixtures::paddedJpeg($limit + 1)])->assertRedirect();
        $this->assertCount(1, $this->liveImages($ad));
        $this->assertSame([$tooLarge], $this->imageErrors());
        // PHP itself stopped the upload (larger than upload_max_filesize): the documented message
        $this->upload($ad, [ImageFixtures::failedUpload('car-640x480.jpg', UPLOAD_ERR_INI_SIZE)])->assertRedirect();
        $this->assertSame([$tooLarge], $this->imageErrors());
        $this->assertCount(1, $this->liveImages($ad));
        $this->assertCount(3, Storage::disk('public_media')->allFiles());
    }

    #[Test]
    public function each_file_is_judged_on_its_own_and_the_others_continue(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [
            ImageFixtures::upload('corrupt.jpg'),              // JPEG magic bytes, but no frame to measure
            ImageFixtures::upload('car-640x480.jpg'),
            ImageFixtures::undecodableJpeg(640, 480),          // a valid header the decoder refuses
            ImageFixtures::upload('small-300x200.png'),
        ])->assertRedirect();

        $this->assertCount(1, $this->liveImages($ad));
        $this->assertSame([
            __('ads.images.invalid'),
            __('ads.images.invalid'),
            __('ads.images.too_small', ['width' => 640, 'height' => 480]),
        ], $this->imageErrors());
        // the summary names the refused files so the owner knows which one to replace
        $this->assertSame(['corrupt.jpg', 'broken-640x480.jpg', 'small-300x200.png'],
            array_map(static fn (array $error): string => (string) $error['name'], session('image_errors')));
        $this->assertSame(__('ads.images.added', ['n' => 1]), session('status'));
    }

    #[Test]
    public function webp_input_needs_a_webp_decoder(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [ImageFixtures::upload('car-640x480.webp')])->assertRedirect();
        $this->assertSame([640, 480], $this->dimensions($this->liveImages($ad)[0]->path_original));

        // GD built without WebP decoding: WebP uploads are refused, JPEG still works
        $this->bindCapabilities(webpDecode: false);
        $other = $this->draftAd();
        $this->upload($other, [ImageFixtures::upload('car-640x480.webp')])->assertRedirect();
        $this->assertSame([], $this->liveImages($other));
        $this->assertImageError(__('ads.images.type_not_allowed'));
        $this->upload($other, [ImageFixtures::upload('car-640x480.jpg')])->assertRedirect();
        $this->assertCount(1, $this->liveImages($other));
    }

    #[Test]
    public function an_upload_without_files_reports_an_error_and_stores_nothing(): void
    {
        $ad = $this->draftAd();
        $this->actingAs($this->user);

        $this->upload($ad, [])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(__('ads.images.no_files'), session('error'));
        $this->assertSame(0, DB::table('ad_images')->count());
        $this->assertSame([], Storage::disk('public_media')->allFiles());
    }

    #[Test]
    public function a_database_failure_leaves_no_file_and_no_half_done_edit_behind(): void
    {
        $this->setSetting('ads.min_images', 2);
        $ad = $this->activeAd(2);

        // the row insert fails INSIDE the upload transaction.
        // on MariaDB/MySQL a trigger is DDL and implicitly commits, so that
        // driver steps OUT of the RefreshDatabase transaction and re-freshes
        // the throwaway database afterwards; sqlite DDL is transactional and
        // needs none of that (US-UPG-02).
        $mysql = DB::connection()->getDriverName() === 'mysql';
        if ($mysql) {
            DB::connection()->commit(); // release the harness wrap
        }

        DB::unprepared($mysql
            ? "CREATE TRIGGER refuse_image BEFORE INSERT ON ad_images FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='simulated failure'"
            : "CREATE TRIGGER refuse_image BEFORE INSERT ON ad_images BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        try {
            $this->withoutExceptionHandling()
                ->upload($ad, [ImageFixtures::upload('car-640x480.jpg')]);
            $this->fail('the insert should have failed');
        } catch (QueryException) {
            $this->addToAssertionCount(1); // the failure propagated; nothing was swallowed
        }

        $this->assertCount(6, Storage::disk('public_media')->allFiles()); // only the two pictures that were already there
        $this->assertCount(2, $this->liveImages($ad));
        $this->assertDatabaseHas('ads', ['id' => $ad->id, 'status' => Ad::STATUS_ACTIVE]); // T12 rolled back too
        $this->assertSame(0, DB::table('ad_revisions')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'ad.edited', 'subject_id' => $ad->id]);

        if ($mysql) {
            DB::unprepared('DROP TRIGGER IF EXISTS refuse_image');
            Artisan::call('migrate:fresh', ['--force' => true]); // the committed leftovers must not leak into the next test
        } else {
            DB::unprepared('DROP TRIGGER refuse_image');
        }
    }

    private function bindCapabilities(bool $webpEncode = true, bool $webpDecode = true): void
    {
        $this->app->singleton(ImageCapabilities::class, fn () => new ImageCapabilities(
            gd: true, webpEncode: $webpEncode, webpDecode: $webpDecode, exif: true,
        ));
    }
}
