<?php

namespace App\Modules\Ads\Support;

/**
 * E §9.1 step 5 (SEC-T39/SEC-T43) — how much memory one decode may take and
 * how the limit is raised for that one picture and put back afterwards. The
 * estimate is deliberately above what GD really needs (a 16 MP JPEG peaks
 * at about 85 MB); the raise is capped so a hostile dimension header can
 * never turn into a memory bomb.
 */
final class ImageMemory
{
    /** A truecolor decoded picture plus a little slack, per pixel. */
    public const BYTES_PER_PIXEL = 8;

    /** Working room around the decode: canvases, resampled copies, the encoder. */
    public const HEADROOM_BYTES = 32 * 1048576;

    /**
     * The raise never goes beyond this, whatever the picture claims.
     * [assumption: no document fixes a ceiling; 512 MiB is a value a small
     * host can still serve and a hostile header cannot exploit.]
     */
    public const RAISE_CAP_BYTES = 512 * 1048576;

    /** The limit is moved in whole steps of this size. */
    private const RAISE_STEP_BYTES = 16 * 1048576;

    private function __construct() {}

    public static function requiredBytes(int $width, int $height, int $fileSize): int
    {
        return $width * $height * self::BYTES_PER_PIXEL + $fileSize + self::HEADROOM_BYTES;
    }

    /**
     * Makes sure the process can hold $bytes more, raising memory_limit for
     * this picture only. The returned closure puts the old limit back — it
     * is returned on every path and is always safe to call.
     *
     * @throws ImageRejectException the picture does not fit under the raise cap
     */
    public static function ensure(int $bytes): callable
    {
        $original = (string) ini_get('memory_limit');
        $restore = static function () use ($original): void {
            @ini_set('memory_limit', $original);
        };

        $limit = PhpResourceLimits::parseSize($original);
        if ($limit === PhpResourceLimits::UNLIMITED) {
            return $restore; // nothing to raise
        }

        $needed = memory_get_usage(true) + $bytes;
        if ($needed <= $limit) {
            return $restore; // already enough
        }

        if ($needed > self::RAISE_CAP_BYTES) {
            throw new ImageRejectException(__('ads.images.cannot_process'), "needs $needed bytes, raise cap is ".self::RAISE_CAP_BYTES);
        }

        $raised = (int) (ceil($needed / self::RAISE_STEP_BYTES) * self::RAISE_STEP_BYTES);
        if (@ini_set('memory_limit', (string) $raised) === false) {
            throw new ImageRejectException(__('ads.images.cannot_process'), 'ini_set refused the raise');
        }

        return $restore;
    }
}
