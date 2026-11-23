<?php

namespace App\Modules\Admin\Support;

use App\Modules\Core\Support\Normalizer;
use RuntimeException;

/**
 * C §6.2.5: TOTP (RFC 6238) with Base32 secrets — 6 digits, 30-second step,
 * ±1 window, constant-time comparison.
 *
 * Self-implemented instead of the google2fa package [documented deviation:
 * the package could not be installed in this sandbox; the algorithm is the
 * standard one and is verified against RFC 6238 test vectors].
 */
final class Totp
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Generate a 20-byte secret, Base32-encoded (32 chars, unpadded). */
    public static function generateSecret(): string
    {
        $bytes = '';
        for ($i = 0; $i < 20; $i++) {
            $bytes .= chr(random_int(0, 255));
        }

        return self::encodeBase32($bytes);
    }

    /**
     * Verify a 6-digit code against the current or ±1 time step.
     * Persian/Arabic digits are normalized first.
     */
    public static function verify(string $secret, string $code): bool
    {
        $code = Normalizer::digits($code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $counter = (int) floor(time() / 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            if (hash_equals(self::at($secret, $counter + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    /** Deterministic TOTP at an absolute time and step (testable). */
    public static function atTime(string $secret, int $unixTime): string
    {
        return self::at($secret, (int) floor($unixTime / 30));
    }

    public static function codeForStep(string $secret, int $counter): string
    {
        return self::at($secret, $counter);
    }

    public static function uri(string $email, string $secret): string
    {
        return 'otpauth://totp/'.rawurlencode('car-platform:'.$email)
            .'?secret='.$secret.'&issuer=car-platform';
    }

    private static function at(string $secret, int $counter): string
    {
        $key = self::decodeBase32($secret);
        if ($key === '') {
            throw new RuntimeException('invalid TOTP secret');
        }

        $message = pack('N2', ($counter >> 32) & 0xFFFFFFFF, $counter & 0xFFFFFFFF);
        $hash = hash_hmac('sha1', $message, $key, true);

        // dynamic truncation (RFC 4226)
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function encodeBase32(string $bytes): string
    {
        $out = '';
        $bits = 0;
        $value = 0;
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $value = ($value << 8) | ord($bytes[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $out .= self::BASE32_ALPHABET[($value >> ($bits - 5)) & 31];
                $bits -= 5;
            }
        }
        if ($bits > 0) {
            $out .= self::BASE32_ALPHABET[($value << (5 - $bits)) & 31];
        }

        return $out;
    }

    public static function decodeBase32(string $text): string
    {
        $text = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $text) ?? '');
        $out = '';
        $bits = 0;
        $value = 0;
        for ($i = 0, $n = strlen($text); $i < $n; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $text[$i]);
            if ($pos === false) {
                return '';
            }
            $value = ($value << 5) | $pos;
            $bits += 5;
            if ($bits >= 8) {
                $out .= chr(($value >> ($bits - 8)) & 0xFF);
                $bits -= 8;
            }
        }

        return $out;
    }
}
