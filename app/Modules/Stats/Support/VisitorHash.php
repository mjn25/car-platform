<?php

namespace App\Modules\Stats\Support;

use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\Request;

/**
 * N §4.3 — the visitor identity is a DAILY salted hash. The salt rotates
 * with the Tehran calendar day, so tracking one visitor across days is
 * impossible; the raw IP/UA are never stored anywhere (N-T19/T20).
 */
final class VisitorHash
{
    public static function dailySalt(string $tehranDate): string
    {
        $pepper = (string) config('stats.pepper');

        return hash_hmac('sha256', $tehranDate, $pepper === '' ? 'stats-pepper-fallback' : $pepper);
    }

    /** @return string 16 hex chars */
    public static function from(Request $request): string
    {
        $ip = (string) $request->ip();
        $ua = (string) $request->userAgent();
        $salt = self::dailySalt(now('Asia/Tehran')->toDateString());

        return substr(hash_hmac('sha256', $ip.'|'.$ua, $salt), 0, 16);
    }

    /** The half-hour dedupe bucket (N §4.2): floor(unix ÷ dedupe_minutes×60). */
    public static function bucket(): int
    {
        $minutes = max(5, (int) Settings::get('stats.dedupe_minutes'));

        return (int) floor(now()->timestamp / ($minutes * 60));
    }

    /** The day-number bucket for the unique-per-Tehran-day counts. */
    public static function dayBucket(): int
    {
        return (int) floor(now('Asia/Tehran')->startOfDay()->timestamp / 86400);
    }
}
