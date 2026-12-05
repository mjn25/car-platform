<?php

namespace App\Modules\Ads\Support;

/**
 * One encoded picture and its real dimensions (after any EXIF rotation and
 * downscale) — the thing ImageStorage writes to the disk.
 */
final readonly class ImageVariant
{
    public function __construct(
        public readonly string $bytes,
        public readonly int $width,
        public readonly int $height,
    ) {}
}
