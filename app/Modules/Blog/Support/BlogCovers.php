<?php

namespace App\Modules\Blog\Support;

use App\Modules\Ads\Support\ImageLimits;
use App\Modules\Ads\Support\ImageProcessor;
use App\Modules\Ads\Support\ImageRejectException;
use App\Modules\Ads\Support\ImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The cover picture of a post (C section 5.10 featured_image_path). The
 * upload rides the SAME hardened pipeline as the ad pictures (E section
 * 9.1): a full re-encode with EXIF/GPS stripped — no upload bytes survive —
 * and lands on the public_media disk under blog/. The alt text rule
 * (US-C-27: a cover without alt is refused) lives in PostService.
 */
final class BlogCovers
{
    private const DISK = ImageStorage::DISK;

    private function __construct() {}

    /**
     * @throws PostServiceException with the owner-facing message
     */
    public static function store(UploadedFile $file): string
    {
        try {
            $processed = app(ImageProcessor::class)->process($file, ImageLimits::fromSettings());
        } catch (ImageRejectException $e) {
            throw new PostServiceException('cover_rejected');
        } catch (Throwable $e) {
            throw new PostServiceException('cover_rejected');
        }

        $name = sprintf('blog/%s/%s', now()->format('y/m'), bin2hex(random_bytes(20)));
        $path = $name.'.'.$processed->extension;

        Storage::disk(self::DISK)->put($path, $processed->original->bytes);

        return $path;
    }

    /** The public URL of a stored cover. */
    public static function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return ImageStorage::url($path);
    }

    /** The file behind a replaced/removed cover is deleted (best effort). */
    public static function discard(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        try {
            Storage::disk(self::DISK)->delete($path);
        } catch (Throwable) {
            // a missing file is fine; the orphan sweep collects the rest
        }
    }
}
