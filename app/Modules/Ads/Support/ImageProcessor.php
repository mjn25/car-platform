<?php

namespace App\Modules\Ads\Support;

use Illuminate\Http\UploadedFile;

/**
 * E §9.1 — the upload pipeline for ONE file, steps 1–8. Every refusal is an
 * ImageRejectException carrying the owner-facing message; everything
 * expensive happens before any lock or row write. The output is a FULL
 * re-encode (step 5): no EXIF/GPS/ICC, no polyglot payload, no bytes of the
 * upload survive into what is stored.
 */
final class ImageProcessor
{
    private const JPEG = 'image/jpeg';

    private const PNG = 'image/png';

    private const WEBP = 'image/webp';

    public function __construct(private readonly ImageCapabilities $capabilities) {}

    /**
     * @throws ImageRejectException with the message the owner sees
     */
    public function process(UploadedFile $file, ImageLimits $limits): ProcessedImage
    {
        // steps 1–2: what PHP and the settings say about the size
        if ($file->getError() !== UPLOAD_ERR_OK) {
            // every PHP upload error is presented as the documented size message (E §9.1 step 1)
            throw $this->reject(__('ads.images.too_large', ['max' => $limits->maxMegabytes()]), 'upload error '.$file->getError());
        }
        $size = (int) $file->getSize();
        if ($size > $limits->maxBytes) {
            throw $this->reject(__('ads.images.too_large', ['max' => $limits->maxMegabytes()]), "$size bytes");
        }

        if (! $this->capabilities->gd || ! $this->capabilities->exif) {
            // E §9.3: fail closed — without GD or EXIF the pipeline must not guess
            throw $this->reject(__('ads.images.cannot_process'), 'GD or EXIF missing');
        }

        $path = $file->getRealPath();
        if ($path === false || ! is_file($path)) {
            throw $this->reject(__('ads.images.invalid'), 'no real path');
        }

        // step 3: the REAL type — never the name, never the client Content-Type
        $decoder = match ((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path)) {
            self::JPEG => 'jpeg',
            self::PNG => 'png',
            self::WEBP => $this->capabilities->webpDecode ? 'webp' : null,
            default => null,
        };
        if ($decoder === null) {
            throw $this->reject(__('ads.images.type_not_allowed'), 'finfo type');
        }

        // step 4: dimensions and the pixel ceiling, BEFORE the decode
        $header = @getimagesize($path);
        if (! is_array($header)) {
            throw $this->reject(__('ads.images.invalid'), 'getimagesize failed');
        }
        $width = (int) $header[0];
        $height = (int) $header[1];
        if ($width < 1 || $height < 1) {
            throw $this->reject(__('ads.images.invalid'), 'zero dimensions');
        }
        if ($width < $limits->minWidth || $height < $limits->minHeight) {
            throw $this->reject(__('ads.images.too_small', ['width' => $limits->minWidth, 'height' => $limits->minHeight]), "{$width}x{$height}");
        }
        if ($width * $height > $limits->maxPixels) {
            throw $this->reject(__('ads.images.too_many_pixels'), "{$width}x{$height}");
        }

        // step 5: decode and re-encode under a limit that fits THIS picture
        $restore = ImageMemory::ensure(ImageMemory::requiredBytes($width, $height, $size));
        try {
            return $this->render($decoder, $path, $limits);
        } finally {
            $restore();
        }
    }

    private function render(string $decoder, string $path, ImageLimits $limits): ProcessedImage
    {
        $source = match ($decoder) {
            'jpeg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            default => @imagecreatefromwebp($path),
        };
        if (! $source instanceof \GdImage) {
            throw $this->reject(__('ads.images.invalid'), 'decode failed');
        }

        // the EXIF rotation is applied BEFORE the metadata is dropped (E §9.1 step 5)
        $upright = $decoder === 'jpeg' ? $this->orient($source, $path) : $source;

        try {
            $original = $this->fit($upright, $limits->maxOutputWidth, $limits->quality); // step 6
            $medium = $this->fit($upright, ImageLimits::MEDIUM_WIDTH, $limits->quality); // step 8
            $thumb = $this->fit($upright, ImageLimits::THUMB_WIDTH, $limits->quality);   // step 8
        } finally {
            imagedestroy($upright);
        }

        // step 7: WebP when the build can write it, JPEG when it cannot
        $extension = $this->capabilities->webpEncode ? 'webp' : 'jpg';

        return new ProcessedImage(
            $original,
            $medium,
            $thumb,
            $extension,
            $extension === 'webp' ? self::WEBP : self::JPEG,
        );
    }

    /**
     * The EXIF orientation of a JPEG, expressed as the GD calls that produce
     * the upright picture. GD turns counter-clockwise, so a quarter turn
     * clockwise is angle 270. 1 needs nothing; there is no orientation 9.
     */
    private function orient(\GdImage $image, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        if ($orientation < 2 || $orientation > 8) {
            return $image;
        }

        $result = $image;
        $turned = match ($orientation) {
            3 => @imagerotate($image, 180, 0),
            5, 6, 7 => @imagerotate($image, 270, 0),
            8 => @imagerotate($image, 90, 0),
            default => null, // 2 and 4 only flip
        };
        if ($turned instanceof \GdImage) {
            imagedestroy($image);
            $result = $turned;
        }

        if (in_array($orientation, [2, 5], true)) {
            @imageflip($result, IMG_FLIP_HORIZONTAL);
        } elseif (in_array($orientation, [4, 7], true)) {
            @imageflip($result, IMG_FLIP_VERTICAL);
        }

        return $result;
    }

    /**
     * One version of the upright picture: never upscaled, white behind
     * transparent areas, fresh bytes of the target type only.
     */
    private function fit(\GdImage $source, int $maxWidth, int $quality): ImageVariant
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $width = min($sourceWidth, $maxWidth);
        $height = (int) floor($sourceHeight * ($width / $sourceWidth));

        $canvas = imagecreatetruecolor($width, $height);
        if (! $canvas instanceof \GdImage) {
            throw $this->reject(__('ads.images.cannot_process'), 'canvas');
        }
        $white = (int) imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        try {
            ob_start();
            $encoded = $this->capabilities->webpEncode
                ? @imagewebp($canvas, null, $quality)
                : @imagejpeg($canvas, null, $quality);
            $bytes = (string) ob_get_clean();
        } finally {
            imagedestroy($canvas);
        }

        if ($encoded === false) {
            throw $this->reject(__('ads.images.cannot_process'), 'encode failed');
        }

        return new ImageVariant($bytes, $width, $height);
    }

    private function reject(string $userMessage, string $internal): ImageRejectException
    {
        return new ImageRejectException($userMessage, $internal);
    }
}
