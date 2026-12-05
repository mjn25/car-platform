<?php

namespace App\Modules\Ads\Support;

use App\Modules\Core\Support\Settings\Settings;

/**
 * E §9.1 — the picture limits of the settings, in the units the pipeline
 * works with. Settings are the only source; nothing is hardcoded (AGENTS §4).
 */
final readonly class ImageLimits
{
    public const BYTES_PER_MEGABYTE = 1048576;

    /** E §9.1 step 8: the fixed widths of the derived versions. */
    public const MEDIUM_WIDTH = 800;

    public const THUMB_WIDTH = 400;

    public function __construct(
        public readonly int $maxBytes,
        public readonly int $minWidth,
        public readonly int $minHeight,
        public readonly int $maxPixels,
        public readonly int $maxOutputWidth,
        public readonly int $quality,
    ) {}

    public static function fromSettings(): self
    {
        return new self(
            maxBytes: (int) Settings::get('ads.image.max_mb') * self::BYTES_PER_MEGABYTE,
            minWidth: (int) Settings::get('ads.image.min_width'),
            minHeight: (int) Settings::get('ads.image.min_height'),
            maxPixels: (int) Settings::get('ads.image.max_pixels'),
            maxOutputWidth: (int) Settings::get('ads.image.max_output_width'),
            quality: (int) Settings::get('ads.image.webp_quality'),
        );
    }

    /** The whole number the owner sees in the size message. */
    public function maxMegabytes(): int
    {
        return intdiv($this->maxBytes, self::BYTES_PER_MEGABYTE);
    }
}
