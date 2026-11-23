<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Phone;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Identity\Support\Sms\SmsDriver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * B §4.3/§6.B1: OTP core — generation, hashed storage, caps and locks.
 *
 * Read path rules (B §6.B1):
 * - Codes are 6 digits, generated with random_int, stored only as
 *   HMAC-SHA256(phone|code, OTP_PEPPER).
 * - Caps, in order: resend cooldown (per phone), hourly phone cap,
 *   per-minute IP cap, rolling-24h IP cap, global hourly cap.
 * - Locks: fail counters (cache, 1h window) per phone and per IP; reaching
 *   the threshold locks the phone/IP for the configured minutes.
 * - A failed SMS delivery removes the row, so caps and the cooldown never
 *   punish the user for a transport failure (B-T07).
 * - The raw phone number is never logged; audit meta carries phone_hash.
 */
final class OtpService
{
    public const CODE_LENGTH = 6;

    /** Failure-counter window (B §6.B1 step 7: "failures per hour"). */
    private const FAIL_WINDOW_SECONDS = 3600;

    public static function send(string $phoneInput, string $ip): void
    {
        $phone = Phone::normalize($phoneInput);
        if ($phone === null) {
            throw new OtpException(OtpException::INVALID_PHONE);
        }

        self::assertNotLocked($phone, $ip);

        $now = Carbon::now('UTC');
        self::assertCaps($phone, $ip, $now);

        $code = str_pad((string) random_int(0, 10 ** self::CODE_LENGTH - 1), self::CODE_LENGTH, '0', STR_PAD_LEFT);
        $expiresAt = $now->copy()->addSeconds((int) Settings::get('otp.expire_seconds'));

        $id = DB::transaction(function () use ($phone, $code, $expiresAt, $ip, $now): int {
            // a new code invalidates all still-active codes of this phone
            DB::table('otp_codes')
                ->where('phone', $phone)
                ->whereNull('consumed_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => $now->format('Y-m-d H:i:s.u')]);

            DB::table('otp_codes')->insert([
                'phone' => $phone,
                'code_hash' => self::hash($phone, $code),
                'expires_at' => $expiresAt->format('Y-m-d H:i:s.u'),
                'attempts' => 0,
                'consumed_at' => null,
                'invalidated_at' => null,
                'ip' => $ip,
                'created_at' => $now->format('Y-m-d H:i:s.u'),
            ]);

            return (int) DB::table('otp_codes')->max('id');
        });

        try {
            app(SmsDriver::class)->send($phone, __('identity.otp_sms', ['code' => $code]));
        } catch (Throwable) {
            // B-T07: a failed send must not count towards any cap or cooldown
            DB::table('otp_codes')->where('id', $id)->delete();
            throw new OtpException(OtpException::SEND_FAILED);
        }

        AuditLogger::record(
            'otp.sent',
            Actor::guest(),
            Subject::make('phone'),
            ['phone_hash' => Phone::hash($phone), 'channel' => app(SmsDriver::class)->name()],
            false
        );
    }

    public static function verify(string $phoneInput, string $codeInput, string $ip): OtpVerification
    {
        $phone = Phone::normalize($phoneInput);
        $code = preg_replace('/[^0-9]/', '', Normalizer::digits($codeInput)) ?? '';

        if ($phone === null || preg_match('/^\d{'.self::CODE_LENGTH.'}$/', $code) !== 1) {
            throw new OtpException(OtpException::INVALID_CODE);
        }

        self::assertNotLocked($phone, $ip);

        $row = DB::table('otp_codes')
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->orderByDesc('id')
            ->first();

        if ($row === null || Carbon::parse($row->expires_at, 'UTC')->isPast()) {
            throw new OtpException(OtpException::EXPIRED);
        }

        $maxAttempts = (int) Settings::get('otp.max_attempts_per_code');

        // atomic attempts increment (B §6.B1 step 5)
        $updated = DB::table('otp_codes')
            ->where('id', $row->id)
            ->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->where('attempts', '<', $maxAttempts)
            ->update(['attempts' => DB::raw('attempts + 1')]);

        if ($updated === 0) {
            throw new OtpException(OtpException::TOO_MANY_ATTEMPTS);
        }

        if (! hash_equals((string) $row->code_hash, self::hash($phone, $code))) {
            $attemptsLeft = max(0, $maxAttempts - ((int) $row->attempts + 1));

            AuditLogger::record(
                'otp.verify_failed',
                Actor::guest(),
                Subject::make('phone'),
                ['phone_hash' => Phone::hash($phone), 'attempts_left' => $attemptsLeft],
                false
            );

            self::registerFailure($phone, $ip);

            throw new OtpException(OtpException::WRONG_CODE, attemptsLeft: $attemptsLeft);
        }

        // atomic consume — a second consumer loses the race (B-T13)
        $consumed = DB::table('otp_codes')
            ->where('id', $row->id)
            ->whereNull('consumed_at')
            ->whereNull('invalidated_at')
            ->update(['consumed_at' => Carbon::now('UTC')->format('Y-m-d H:i:s.u')]);

        if ($consumed === 0) {
            throw new OtpException(OtpException::EXPIRED);
        }

        // success clears the failure counters (B §6.B1 step 8)
        Cache::forget(self::phoneFailKey($phone));
        Cache::forget(self::ipFailKey($ip));

        return new OtpVerification($phone, (int) $row->id);
    }

    /** Phone/IP lock check; the lock value holds the "until" timestamp. */
    private static function assertNotLocked(string $phone, string $ip): void
    {
        $until = Cache::get(self::phoneLockKey($phone)) ?? Cache::get(self::ipLockKey($ip));

        if ($until !== null) {
            $minutesLeft = max(1, (int) ceil(abs(Carbon::now('UTC')->diffInSeconds(Carbon::parse((string) $until, 'UTC'))) / 60));

            throw new OtpException(OtpException::LOCKED, minutesLeft: $minutesLeft);
        }
    }

    /** Caps in spec order; each failure throws with its own reason. */
    private static function assertCaps(string $phone, string $ip, Carbon $now): void
    {
        // resend cooldown — measured from the last row of this phone
        $last = DB::table('otp_codes')->where('phone', $phone)->max('created_at');
        $cooldown = (int) Settings::get('otp.resend_cooldown_seconds');
        if ($last !== null) {
            // Carbon 3 diffInSeconds is signed; take the absolute elapsed time
            $elapsed = abs($now->diffInSeconds(Carbon::parse((string) $last, 'UTC')));
            if ($elapsed < $cooldown) {
                throw new OtpException(OtpException::COOLDOWN, secondsLeft: (int) ceil($cooldown - $elapsed));
            }
        }

        if (self::countSince($now->copy()->subHour(), phone: $phone) >= (int) Settings::get('otp.max_send_per_phone_per_hour')) {
            throw new OtpException(OtpException::PHONE_HOURLY_LIMIT);
        }

        if (self::countSince($now->copy()->subMinute(), ip: $ip) >= (int) Settings::get('otp.max_send_per_ip_per_minute')) {
            throw new OtpException(OtpException::IP_MINUTE_LIMIT);
        }

        if (self::countSince($now->copy()->subDay(), ip: $ip) >= (int) Settings::get('otp.max_send_per_ip_per_day')) {
            throw new OtpException(OtpException::IP_DAILY_LIMIT);
        }

        $globalCount = self::countSince($now->copy()->subHour());
        if ($globalCount >= (int) Settings::get('otp.global_max_send_per_hour')) {
            AuditLogger::record(
                'otp.global_limit_hit',
                Actor::guest(),
                Subject::make('system'),
                ['count' => $globalCount],
                false
            );
            throw new OtpException(OtpException::GLOBAL_LIMIT);
        }
    }

    private static function countSince(Carbon $since, ?string $phone = null, ?string $ip = null): int
    {
        return DB::table('otp_codes')
            ->when($phone !== null, fn ($q) => $q->where('phone', $phone))
            ->when($ip !== null, fn ($q) => $q->where('ip', $ip))
            ->where('created_at', '>=', $since->format('Y-m-d H:i:s.u'))
            ->count();
    }

    /** Failure counters for the phone and the IP; creates a lock at threshold. */
    private static function registerFailure(string $phone, string $ip): void
    {
        $phoneFails = self::bumpCounter(self::phoneFailKey($phone));
        $ipFails = self::bumpCounter(self::ipFailKey($ip));

        $phoneThreshold = (int) Settings::get('otp.phone_fail_lock_threshold');
        $ipThreshold = (int) Settings::get('otp.ip_fail_lock_threshold');

        if ($phoneFails >= $phoneThreshold) {
            self::createLock(self::phoneLockKey($phone), (int) Settings::get('otp.phone_lock_minutes'), 'phone_fail_threshold', $phone, $ip);
        }

        if ($ipFails >= $ipThreshold) {
            self::createLock(self::ipLockKey($ip), (int) Settings::get('otp.ip_lock_minutes'), 'ip_fail_threshold', $phone, $ip);
        }
    }

    private static function bumpCounter(string $key): int
    {
        if (Cache::add($key, 1, self::FAIL_WINDOW_SECONDS)) {
            return 1;
        }

        return (int) Cache::increment($key);
    }

    private static function createLock(string $key, int $minutes, string $reason, string $phone, string $ip): void
    {
        $until = Carbon::now('UTC')->addMinutes($minutes);

        if (Cache::add($key, $until->toISOString(), $minutes * 60)) {
            AuditLogger::record(
                'otp.locked',
                Actor::guest(),
                Subject::make('phone'),
                [
                    'phone_hash' => Phone::hash($phone),
                    'ip' => $ip,
                    'reason' => $reason,
                    'until' => $until->toISOString(),
                ],
                false
            );
        }
    }

    private static function phoneLockKey(string $phone): string
    {
        return 'lock:phone:'.Phone::hash($phone);
    }

    private static function ipLockKey(string $ip): string
    {
        return 'lock:ip:'.$ip;
    }

    private static function phoneFailKey(string $phone): string
    {
        return 'otp:fail:phone:'.Phone::hash($phone);
    }

    private static function ipFailKey(string $ip): string
    {
        return 'otp:fail:ip:'.$ip;
    }

    private static function hash(string $phone, string $code): string
    {
        $pepper = (string) config('security.otp_pepper', '');

        if ($pepper === '') {
            if (app()->environment('production')) {
                throw new RuntimeException('OTP_PEPPER is not configured.');
            }
            $pepper = 'insecure-local-pepper-otp';
        }

        return hash_hmac('sha256', $phone.'|'.$code, $pepper);
    }
}
