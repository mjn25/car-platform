<?php

namespace App\Modules\Identity\Support;

use Illuminate\Contracts\Session\Session;

/**
 * B §5: session keys of the OTP auth flow and their 10-minute lifetimes.
 *
 * - otp.phone: the phone an OTP was requested for (send → verify form).
 * - reg.phone_verified: a phone verified but not yet registered (verify →
 *   registration form); consumed by the registration step.
 *
 * The phone never travels in URLs or hidden inputs — only the server-side
 * session. All readers discard stale payloads defensively.
 */
final class AuthFlow
{
    public const OTP_PHONE = 'otp.phone';

    public const REG_PHONE_VERIFIED = 'reg.phone_verified';

    public const TTL_MINUTES = 10;

    public static function putOtpPhone(Session $session, string $phone): void
    {
        $session->put(self::OTP_PHONE, [
            'phone' => $phone,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ]);
    }

    public static function otpPhone(Session $session): ?string
    {
        return self::read($session, self::OTP_PHONE);
    }

    public static function forgetOtpPhone(Session $session): void
    {
        $session->forget(self::OTP_PHONE);
    }

    public static function putVerifiedPhone(Session $session, string $phone): void
    {
        $session->put(self::REG_PHONE_VERIFIED, [
            'phone' => $phone,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
        ]);
    }

    public static function verifiedPhone(Session $session): ?string
    {
        return self::read($session, self::REG_PHONE_VERIFIED);
    }

    public static function forgetVerifiedPhone(Session $session): void
    {
        $session->forget(self::REG_PHONE_VERIFIED);
    }

    private static function read(Session $session, string $key): ?string
    {
        $payload = $session->get($key);

        if (! is_array($payload) || ! isset($payload['phone'], $payload['expires_at'])) {
            return null;
        }

        if ((int) $payload['expires_at'] < now()->getTimestamp()) {
            $session->forget($key);

            return null;
        }

        return (string) $payload['phone'];
    }
}
