<?php

namespace App\Modules\Ads\Support;

/**
 * E §9.1/§9.3 — what this PHP build can do with pictures, asked once per
 * process and bound as a singleton. Every probe runs real GD work instead
 * of trusting extension_loaded alone: a build can ship the extension
 * without the codec, and the pipeline must fall back to JPEG or refuse
 * (SEC-T39: fail closed on what the code cannot really do).
 */
final readonly class ImageCapabilities
{
    public function __construct(
        public readonly bool $gd,
        public readonly bool $webpEncode,
        public readonly bool $webpDecode,
        public readonly bool $exif,
    ) {}

    public static function detect(): self
    {
        $gd = extension_loaded('gd')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagecopyresampled')
            && function_exists('imagejpeg');

        return new self(
            gd: $gd,
            webpEncode: $gd && self::probeWebpEncode(),
            webpDecode: $gd && self::probeWebpDecode(),
            exif: function_exists('exif_read_data'),
        );
    }

    /** A real encode of a 2×2 picture — imagewebp may exist and still fail. */
    private static function probeWebpEncode(): bool
    {
        if (! function_exists('imagewebp')) {
            return false;
        }

        $image = imagecreatetruecolor(2, 2);
        if (! $image instanceof \GdImage) {
            return false;
        }

        ob_start();
        $encoded = @imagewebp($image);
        ob_end_clean();
        imagedestroy($image);

        return $encoded !== false;
    }

    /** A real decode of the 2×2 WebP the encode probe produces. */
    private static function probeWebpDecode(): bool
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromwebp')) {
            return false;
        }

        $image = imagecreatetruecolor(2, 2);
        if (! $image instanceof \GdImage) {
            return false;
        }

        ob_start();
        $encoded = @imagewebp($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        if ($encoded === false || ! is_string($bytes) || $bytes === '') {
            return false;
        }

        return @imagecreatefromstring($bytes) instanceof \GdImage;
    }
}
