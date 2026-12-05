<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Image inputs of the S5 image tests (E §9, SEC-T39..T45).
 *
 * Static files live in tests/fixtures/images/ (listed in the README there).
 * Inputs that depend on a size or pixel boundary are built at run time so
 * the boundary stays visible in the test: exactly max_mb, exactly
 * max_pixels, and 8000×8000 (= 64 MP = 192 MB once decoded).
 */
final class ImageFixtures
{
    private const FIXTURE_DIR = __DIR__.'/../fixtures/images';

    /** @var array<string, string> temp path per generated input */
    private static array $generated = [];

    public static function path(string $name): string
    {
        $path = self::FIXTURE_DIR.'/'.$name;
        if (! is_file($path)) {
            throw new RuntimeException("missing image fixture: {$name}");
        }

        return $path;
    }

    /** A test-mode upload of a static fixture (the client MIME is ours to lie about). */
    public static function upload(string $name, ?string $clientName = null, ?string $clientMime = null): UploadedFile
    {
        return new UploadedFile(self::path($name), $clientName ?? $name, $clientMime, null, true);
    }

    /** An upload PHP itself rejected (larger than upload_max_filesize, …). */
    public static function failedUpload(string $name, int $error): UploadedFile
    {
        return new UploadedFile(self::path($name), $name, null, $error, true);
    }

    /**
     * A real, fully decodable baseline JPEG whose every 8×8 block is flat,
     * so huge dimensions cost a few bytes (8000×8000 ≈ 1.1 MB). The declared
     * dimensions are TRUE — the scan carries one 16×16 MCU for every 16×16
     * block of the picture and getimagesize agrees — so nothing but the
     * pixel check (before the decode) can keep it out of memory.
     */
    public static function flatJpeg(int $width, int $height): UploadedFile
    {
        return self::tempUpload("flat-{$width}x{$height}.jpg", fn () => self::minimalJpeg($width, $height, 8));
    }

    /** The same header with 12-bit precision: getimagesize passes, the decoder must refuse it. */
    public static function undecodableJpeg(int $width, int $height): UploadedFile
    {
        return self::tempUpload("broken-{$width}x{$height}.jpg", fn () => self::minimalJpeg($width, $height, 12));
    }

    /** The normal JPEG with zero padding after its EOI, to exactly $bytes (size == max_mb is allowed). */
    public static function paddedJpeg(int $bytes): UploadedFile
    {
        return self::tempUpload("padded-{$bytes}.jpg", function () use ($bytes): string {
            $jpeg = (string) file_get_contents(self::path('car-640x480.jpg'));
            if (strlen($jpeg) > $bytes) {
                throw new RuntimeException('paddedJpeg: the base JPEG is larger than the requested size');
            }

            return $jpeg.str_repeat("\0", $bytes - strlen($jpeg));
        });
    }

    /** A photo-like JPEG of any size (used above max_output_width). */
    public static function wideJpeg(int $width, int $height): UploadedFile
    {
        return self::tempUpload("wide-{$width}x{$height}.jpg", function () use ($width, $height): string {
            $image = imagecreatetruecolor($width, $height);
            for ($y = 0; $y < $height; $y++) {
                // 0.45 keeps every channel inside 0..255 for any height
                $c = (int) (0.45 * $y / $height * 255);
                imageline($image, 0, $y, $width - 1, $y, imagecolorallocate($image, 40 + $c, 120 - $c, 200 - $c));
            }
            imagefilledrectangle($image, intdiv($width, 4), intdiv($height, 3), intdiv($width, 4) * 3, intdiv($height, 3) * 2, imagecolorallocate($image, 200, 30, 30));
            ob_start();
            imagejpeg($image, null, 88);
            imagedestroy($image);

            return (string) ob_get_clean();
        });
    }

    /** A flat-color PNG of any size (the PNG decoder needs ~7 bytes per pixel). */
    public static function flatPng(int $width, int $height): UploadedFile
    {
        return self::tempUpload("flat-{$width}x{$height}.png", function () use ($width, $height): string {
            $image = imagecreatetruecolor($width, $height);
            imagefill($image, 0, 0, imagecolorallocate($image, 30, 110, 180));
            imagefilledrectangle($image, 0, 0, intdiv($width, 2), intdiv($height, 2), imagecolorallocate($image, 220, 180, 40));
            ob_start();
            imagepng($image, null, 6);
            imagedestroy($image);

            return (string) ob_get_clean();
        });
    }

    /**
     * Baseline JPEG, 4:2:0, every coefficient zero (mid-gray), one DC + EOB
     * per block: Y blocks 4 × ("00" + "1010") and Cb/Cr 2 × the same →
     * "001010" × 6 = 36 bits per MCU; two MCUs = the 9-byte pattern below.
     */
    private static function minimalJpeg(int $width, int $height, int $precision): string
    {
        $dcBits = pack('C16', 0, 1, 5, 1, 1, 1, 1, 1, 1, 0, 0, 0, 0, 0, 0, 0);
        $dcValues = pack('C12', 0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11);
        $acBits = pack('C16', 0, 2, 1, 3, 3, 2, 4, 3, 5, 5, 4, 4, 0, 0, 1, 125);
        $acValues = pack('C162',
            0x01, 0x02, 0x03, 0x00, 0x04, 0x11, 0x05, 0x12,
            0x21, 0x31, 0x41, 0x06, 0x13, 0x51, 0x61, 0x07,
            0x22, 0x71, 0x14, 0x32, 0x81, 0x91, 0xA1, 0x08,
            0x23, 0x42, 0xB1, 0xC1, 0x15, 0x52, 0xD1, 0xF0,
            0x24, 0x33, 0x62, 0x72, 0x82, 0x09, 0x0A, 0x16,
            0x17, 0x18, 0x19, 0x1A, 0x25, 0x26, 0x27, 0x28,
            0x29, 0x2A, 0x34, 0x35, 0x36, 0x37, 0x38, 0x39,
            0x3A, 0x43, 0x44, 0x45, 0x46, 0x47, 0x48, 0x49,
            0x4A, 0x53, 0x54, 0x55, 0x56, 0x57, 0x58, 0x59,
            0x5A, 0x63, 0x64, 0x65, 0x66, 0x67, 0x68, 0x69,
            0x6A, 0x73, 0x74, 0x75, 0x76, 0x77, 0x78, 0x79,
            0x7A, 0x83, 0x84, 0x85, 0x86, 0x87, 0x88, 0x89,
            0x8A, 0x92, 0x93, 0x94, 0x95, 0x96, 0x97, 0x98,
            0x99, 0x9A, 0xA2, 0xA3, 0xA4, 0xA5, 0xA6, 0xA7,
            0xA8, 0xA9, 0xAA, 0xB2, 0xB3, 0xB4, 0xB5, 0xB6,
            0xB7, 0xB8, 0xB9, 0xBA, 0xC2, 0xC3, 0xC4, 0xC5,
            0xC6, 0xC7, 0xC8, 0xC9, 0xCA, 0xD2, 0xD3, 0xD4,
            0xD5, 0xD6, 0xD7, 0xD8, 0xD9, 0xDA, 0xE1, 0xE2,
            0xE3, 0xE4, 0xE5, 0xE6, 0xE7, 0xE8, 0xE9, 0xEA,
            0xF1, 0xF2, 0xF3, 0xF4, 0xF5, 0xF6, 0xF7, 0xF8,
            0xF9, 0xFA,
        );

        $mcus = (int) ceil($width / 16) * (int) ceil($height / 16);
        // two MCUs = 72 bits; the odd tail is one MCU (36 bits) padded with 1-bits
        $scan = str_repeat("\x28\xA2\x8A", intdiv($mcus, 2)).($mcus % 2 === 1 ? "\x28\xA2\x8A\x28\xAF" : '');

        return "\xFF\xD8"                                                                    // SOI
            ."\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"                   // APP0 JFIF
            ."\xFF\xDB\x00\x43\x00".str_repeat("\x01", 64)                                   // DQT (all 1)
            ."\xFF\xC0\x00\x11".chr($precision).pack('n2', $height, $width)                   // SOF0
            ."\x03\x01\x22\x00\x02\x11\x00\x03\x11\x00"                                       // 3 components, 2×2, 1×1, 1×1
            ."\xFF\xC4".pack('n', 31)."\x00".$dcBits.$dcValues                               // DHT DC #0 (Annex K)
            ."\xFF\xC4".pack('n', 181)."\x10".$acBits.$acValues                              // DHT AC #0 (Annex K)
            ."\xFF\xDA\x00\x0C\x03\x01\x00\x02\x00\x03\x00\x00\x3F\x00"                       // SOS
            .$scan
            ."\xFF\xD9";                                                                     // EOI
    }

    /** @param  callable(): string  $build */
    private static function tempUpload(string $name, callable $build): UploadedFile
    {
        if (! isset(self::$generated[$name])) {
            $path = tempnam(sys_get_temp_dir(), 's5img-');
            file_put_contents($path, $build());
            self::$generated[$name] = $path;
        }

        return new UploadedFile(self::$generated[$name], $name, null, null, true);
    }
}
