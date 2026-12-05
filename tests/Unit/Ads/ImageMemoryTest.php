<?php

namespace Tests\Unit\Ads;

use App\Modules\Ads\Support\ImageMemory;
use App\Modules\Ads\Support\ImageRejectException;
use App\Modules\Ads\Support\PhpResourceLimits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * E §9.1 step 5 (SEC-T39/SEC-T43) — US-E-24: how much memory a decode may
 * take and how the limit is raised for one picture and put back afterwards.
 */
final class ImageMemoryTest extends TestCase
{
    private const MIB = 1048576;

    private string|false $originalLimit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalLimit = ini_get('memory_limit');
    }

    protected function tearDown(): void
    {
        ini_set('memory_limit', (string) $this->originalLimit);
        parent::tearDown();
    }

    public static function shorthandSizes(): array
    {
        return [
            'megabytes' => ['128M', 128 * 1048576],
            'small megabytes' => ['2M', 2 * 1048576],
            'gigabyte' => ['1G', 1073741824],
            'kilobytes' => ['512K', 524288],
            'plain bytes' => ['1024', 1024],
            'lower-case unit' => ['8m', 8 * 1048576],
            'zero (post_max_size: unlimited)' => ['0', 0],
            'minus one (unlimited)' => ['-1', -1],
        ];
    }

    #[DataProvider('shorthandSizes')]
    public function ini_sizes_are_read_the_way_php_reads_them(string $value, int $bytes): void
    {
        $this->assertSame($bytes, PhpResourceLimits::parseSize($value));
    }

    #[Test]
    public function from_ini_reads_the_four_limits_of_the_running_php(): void
    {
        $limits = PhpResourceLimits::fromIni([
            'memory_limit' => '256M',
            'upload_max_filesize' => '8M',
            'post_max_size' => '32M',
            'max_file_uploads' => '20',
        ]);

        $this->assertSame([256 * self::MIB, 8 * self::MIB, 32 * self::MIB, 20], [
            $limits->memoryLimit, $limits->uploadMaxFilesize, $limits->postMaxSize, $limits->maxFileUploads,
        ]);
        $this->assertSame(PhpResourceLimits::parseSize((string) ini_get('memory_limit')), PhpResourceLimits::fromIni()->memoryLimit);
    }

    #[Test]
    public function a_picture_needs_eight_bytes_a_pixel_plus_the_file_and_a_headroom(): void
    {
        $this->assertSame(
            16_000_000 * 8 + 4 * self::MIB + 32 * self::MIB,
            ImageMemory::requiredBytes(4000, 4000, 4 * self::MIB),
        );
        // the measured peak of a 16 MP JPEG in GD is about 85 MB: the estimate stays above it
        $this->assertGreaterThan(85 * self::MIB, ImageMemory::requiredBytes(4000, 4000, 0));
    }

    #[Test]
    public function ensure_raises_the_limit_only_as_far_as_the_picture_needs_and_restores_it(): void
    {
        ini_set('memory_limit', '64M');

        $restore = ImageMemory::ensure(100 * self::MIB);
        $limit = PhpResourceLimits::parseSize(ini_get('memory_limit'));

        $this->assertGreaterThanOrEqual(memory_get_usage(true) + 100 * self::MIB, $limit);
        $this->assertLessThanOrEqual(memory_get_usage(true) + 100 * self::MIB + 16 * self::MIB, $limit); // rounded up to 16 MiB steps
        $restore();
        $this->assertSame('64M', ini_get('memory_limit'));
    }

    #[Test]
    public function ensure_leaves_a_limit_that_is_already_enough_alone(): void
    {
        ini_set('memory_limit', '512M');

        $restore = ImageMemory::ensure(self::MIB);
        $this->assertSame('512M', ini_get('memory_limit'));
        $restore();
        $this->assertSame('512M', ini_get('memory_limit'));
    }

    #[Test]
    public function ensure_leaves_an_unlimited_process_alone(): void
    {
        ini_set('memory_limit', '-1');

        $restore = ImageMemory::ensure(ImageMemory::RAISE_CAP_BYTES);
        $this->assertSame('-1', ini_get('memory_limit'));
        $restore();
        $this->assertSame('-1', ini_get('memory_limit'));
    }

    #[Test]
    public function ensure_refuses_what_the_raise_cap_cannot_cover(): void
    {
        ini_set('memory_limit', '64M');

        try {
            ImageMemory::ensure(ImageMemory::RAISE_CAP_BYTES); // plus what is already in use: over the cap
            $this->fail('the raise should have been refused');
        } catch (ImageRejectException $e) {
            $this->assertSame(__('ads.images.cannot_process'), $e->userMessage);
        }

        $this->assertSame('64M', ini_get('memory_limit')); // nothing was changed
    }
}
