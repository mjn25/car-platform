<?php

namespace App\Modules\Ads\Support;

/**
 * E §9.1 steps 5–8: what comes out of the pipeline for one uploaded file —
 * three fresh encodings (original within max_output_width, medium 800,
 * thumb 400) and the type they were written as. Nothing else about the
 * uploaded file survives: no EXIF, no GPS, no payload, no original bytes.
 */
final readonly class ProcessedImage
{
    public function __construct(
        public readonly ImageVariant $original,
        public readonly ImageVariant $medium,
        public readonly ImageVariant $thumb,
        public readonly string $extension, // webp|jpg
        public readonly string $mimeType,  // image/webp|image/jpeg
    ) {}
}
