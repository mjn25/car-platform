<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Support\EnvCheck;
use App\Modules\Ads\Support\ImageCapabilities;
use App\Modules\Ads\Support\ImageEnvironmentChecker;
use App\Modules\Ads\Support\ImageLimits;
use App\Modules\Ads\Support\ImageMemory;
use App\Modules\Ads\Support\PhpResourceLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * E §9.3 — US-E-24: `ads:check-env` proves that the host can run the image
 * pipeline: GD + WebP encode/decode, EXIF, memory_limit against
 * ads.image.max_pixels, upload_max_filesize / post_max_size against
 * ads.image.max_mb, a writable media directory, the rules file of E §9.3 —
 * and, with a real probe file, that PHP is NOT executed inside the media
 * directory (E-T34, SEC-T41). One FAIL → exit code 1; a WARN does not block.
 */
final class AdImageCheckEnvTest extends TestCase
{
    use RefreshDatabase;

    private const MIB = 1048576;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public_media');

        // the rules file of the repository, as a host would have copied it
        Storage::disk('public_media')->put('.htaccess', (string) file_get_contents(public_path('media/.htaccess')));

        $this->phpRunsInMedia(false); // an Apache that obeys the rules file
        $this->bindChecker();
    }

    #[Test]
    public function e_t34_check_env_passes_on_a_ready_host_and_reports_webp_support(): void
    {
        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[OK]   GD')
            ->expectsOutputToContain('[OK]   WebP encode')
            ->expectsOutputToContain('[OK]   WebP decode')
            ->expectsOutputToContain('[OK]   EXIF')
            ->expectsOutputToContain('[OK]   memory_limit')
            ->expectsOutputToContain('[OK]   upload_max_filesize')
            ->expectsOutputToContain('[OK]   post_max_size')
            ->expectsOutputToContain('[OK]   max_file_uploads')
            ->expectsOutputToContain('[OK]   Media disk')
            ->expectsOutputToContain('[OK]   Media .htaccess')
            ->expectsOutputToContain('[OK]   PHP in media')
            ->doesntExpectOutputToContain('[WARN]')
            ->doesntExpectOutputToContain('[FAIL]')
            ->assertSuccessful();

        // no probe file is left behind (the rules file stays; dotfiles are hidden from allFiles)
        $this->assertSame([], $this->nonHiddenFiles());
    }

    #[Test]
    public function e_t34_check_env_reports_the_jpeg_fallback_when_gd_has_no_webp_encoder(): void
    {
        // E §9.1 step 7: without WebP encoding the pipeline stores JPEG — worth a warning, not a blocker
        $this->bindChecker(capabilities: new ImageCapabilities(gd: true, webpEncode: false, webpDecode: true, exif: true));

        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[WARN] WebP encode')
            ->expectsOutputToContain('JPEG')
            ->doesntExpectOutputToContain('[FAIL]')
            ->assertSuccessful();
    }

    #[Test]
    public function e_t34_check_env_warns_when_webp_uploads_cannot_be_decoded(): void
    {
        $this->bindChecker(capabilities: new ImageCapabilities(gd: true, webpEncode: true, webpDecode: false, exif: true));

        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[WARN] WebP decode')
            ->doesntExpectOutputToContain('[FAIL]')
            ->assertSuccessful();
    }

    public static function missingRequirements(): array
    {
        return [
            'no GD' => [new ImageCapabilities(gd: false, webpEncode: false, webpDecode: false, exif: true), 'GD'],
            'no EXIF' => [new ImageCapabilities(gd: true, webpEncode: true, webpDecode: true, exif: false), 'EXIF'],
        ];
    }

    #[DataProvider('missingRequirements')]
    public function check_env_fails_without_gd_or_exif(ImageCapabilities $capabilities, string $check): void
    {
        // GD: nothing can be decoded. EXIF: E §9.1 step 5 (rotation) is impossible → fail closed (SEC-T39)
        $this->bindChecker(capabilities: $capabilities);

        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[FAIL] '.$check)
            ->assertFailed();
    }

    #[Test]
    public function sec_t41_check_env_fails_when_php_runs_inside_the_media_directory(): void
    {
        $this->phpRunsInMedia(true); // a server that ignores the rules file and hands .php to PHP

        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[FAIL] PHP in media')
            ->assertFailed();

        $this->assertSame([], $this->nonHiddenFiles()); // the probe is removed even on failure
    }

    #[Test]
    public function sec_t41_check_env_fails_when_the_media_directory_cannot_be_probed(): void
    {
        // anything but "refused" leaves the question open: a 404, another page, no answer at all
        $this->stubEveryRequest(fn () => Http::response('Not Found', 404));
        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[FAIL] PHP in media')
            ->assertFailed();

        $this->stubEveryRequest(fn () => Http::response('<html>maintenance</html>', 200));
        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[FAIL] PHP in media')
            ->assertFailed();

        $this->stubEveryRequest(fn () => throw new ConnectionException('Connection refused'));
        $this->artisan('ads:check-env')
            ->expectsOutputToContain('[FAIL] PHP in media')
            ->assertFailed();
    }

    #[Test]
    public function check_env_fails_on_php_limits_below_the_settings(): void
    {
        $results = $this->checker(limits: new PhpResourceLimits(
            memoryLimit: -1, uploadMaxFilesize: 2 * self::MIB, postMaxSize: 8 * self::MIB, maxFileUploads: 5,
        ))->check();

        $this->assertSame(EnvCheck::FAIL, $results['upload_max_filesize']->status); // 2M < ads.image.max_mb (4M)
        $this->assertSame(EnvCheck::WARN, $results['post_max_size']->status);       // 8M < 4M × ads.max_images (10)
        $this->assertSame(EnvCheck::WARN, $results['max_file_uploads']->status);    // 5 < 10
        $this->assertSame(EnvCheck::OK, $results['memory_limit']->status);          // unlimited

        // a request cannot even carry ONE picture of the allowed size
        $results = $this->checker(limits: new PhpResourceLimits(
            memoryLimit: -1, uploadMaxFilesize: 8 * self::MIB, postMaxSize: 3 * self::MIB, maxFileUploads: 20,
        ))->check();

        $this->assertSame(EnvCheck::OK, $results['upload_max_filesize']->status);
        $this->assertSame(EnvCheck::FAIL, $results['post_max_size']->status);
    }

    #[Test]
    public function check_env_judges_the_memory_limit_against_the_pixel_ceiling(): void
    {
        // a 16 MP picture: 16,000,000 × 8 bytes + the 4 MiB file + 32 MiB headroom ≈ 158 MiB
        $need = ImageMemory::requiredBytes(16_000_000, 1, 4 * self::MIB);
        $this->assertSame(16_000_000 * 8 + 4 * self::MIB + 32 * self::MIB, $need);

        // too small, but the upload code raises the limit at run time → warn
        $this->assertSame(EnvCheck::WARN, $this->checker(limits: self::limits(memoryLimit: 128 * self::MIB))->check()['memory_limit']->status);
        $this->assertSame(EnvCheck::OK, $this->checker(limits: self::limits(memoryLimit: $need))->check()['memory_limit']->status);
        $this->assertSame(EnvCheck::OK, $this->checker(limits: self::limits(memoryLimit: -1))->check()['memory_limit']->status);

        // more than the runtime raise can ever cover (and the limit is finite) → fail
        $huge = new ImageLimits(maxBytes: 10 * self::MIB, minWidth: 640, minHeight: 480, maxPixels: 100_000_000, maxOutputWidth: 1600, quality: 80);
        $checker = new ImageEnvironmentChecker(new ImageCapabilities(gd: true, webpEncode: true, webpDecode: true, exif: true), self::limits(memoryLimit: 128 * self::MIB), $huge);
        $this->assertSame(EnvCheck::FAIL, $checker->check()['memory_limit']->status);
    }

    #[Test]
    public function check_env_fails_when_the_media_directory_is_not_ready(): void
    {
        // no rules file at all
        Storage::disk('public_media')->delete('.htaccess');
        $results = $this->checker()->check();
        $this->assertSame(EnvCheck::FAIL, $results['media_htaccess']->status);
        $this->assertSame(EnvCheck::OK, $results['media_disk']->status);

        // a rules file someone edited: every byte of E §9.3 has to be there
        Storage::disk('public_media')->put('.htaccess', "Options -Indexes\n");
        $this->assertSame(EnvCheck::FAIL, $this->checker()->check()['media_htaccess']->status);

        // and the file of the repository is the documented one, byte for byte
        $this->assertSame(ImageEnvironmentChecker::MEDIA_HTACCESS, (string) file_get_contents(public_path('media/.htaccess')));
    }

    #[Test]
    public function check_env_fails_when_the_media_directory_is_not_writable(): void
    {
        Storage::forgetDisk('public_media');
        config()->set('filesystems.disks.public_media.root', '/proc/car-platform-media-test'); // cannot exist

        $results = $this->checker()->check();

        $this->assertSame(EnvCheck::FAIL, $results['media_disk']->status);
        $this->assertSame(EnvCheck::FAIL, $results['media_htaccess']->status);
        $this->assertSame(EnvCheck::FAIL, $results['php_in_media']->status);
    }

    #[Test]
    public function the_container_builds_the_checker_from_the_real_host(): void
    {
        $detected = ImageCapabilities::detect();

        $this->assertTrue($detected->gd);
        $this->assertTrue($detected->webpEncode);
        $this->assertTrue($detected->webpDecode);
        $this->assertTrue($detected->exif);
        $this->assertInstanceOf(ImageEnvironmentChecker::class, $this->app->make(ImageEnvironmentChecker::class));
    }

    /**
     * The files of the fake media disk that are not hidden. Storage::fake
     * cleans the disk per test, so anything left is a probe that survived.
     *
     * @return list<string>
     */
    private function nonHiddenFiles(): array
    {
        return array_values(array_filter(
            Storage::disk('public_media')->allFiles(),
            static fn (string $file): bool => ! str_starts_with($file, '.'),
        ));
    }

    /**
     * Replaces the stubbed client entirely. Http::fake alone MERGES stubs
     * (Factory::fake merges into the existing collection) and the FIRST
     * matching stub wins — so a second fake never took effect here.
     */
    private function stubEveryRequest(\Closure $stub): void
    {
        Http::swap((new Factory)->fake($stub));
    }

    /**
     * The answer of the web server to the probe request.
     *
     * @param  bool  $runs  true = the server ignores the rules file and runs the probe file
     */
    private function phpRunsInMedia(bool $runs): void
    {
        $this->stubEveryRequest(function (Request $request) use ($runs) {
            $file = Storage::disk('public_media')->path(Str::after($request->url(), '/media/'));
            if (! $runs || ! is_file($file)) {
                return Http::response('', 403); // "Require all denied"
            }

            ob_start();
            include $file; // what a server without the protection would answer
            $output = (string) ob_get_clean();

            return Http::response($output, 200);
        });
    }

    private function bindChecker(?ImageCapabilities $capabilities = null, ?PhpResourceLimits $limits = null): ImageEnvironmentChecker
    {
        $checker = $this->checker($capabilities, $limits);
        $this->app->instance(ImageEnvironmentChecker::class, $checker);

        return $checker;
    }

    private function checker(?ImageCapabilities $capabilities = null, ?PhpResourceLimits $limits = null): ImageEnvironmentChecker
    {
        return new ImageEnvironmentChecker(
            $capabilities ?? new ImageCapabilities(gd: true, webpEncode: true, webpDecode: true, exif: true),
            $limits ?? self::limits(),
        );
    }

    private static function limits(int $memoryLimit = 512 * self::MIB): PhpResourceLimits
    {
        return new PhpResourceLimits(
            memoryLimit: $memoryLimit, uploadMaxFilesize: 8 * self::MIB, postMaxSize: 64 * self::MIB, maxFileUploads: 20,
        );
    }
}
