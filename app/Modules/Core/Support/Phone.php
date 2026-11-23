<?php

namespace App\Modules\Core\Support;

use RuntimeException;

final class Phone
{
    public static function normalize(string $input): ?string
    {
        $s = Normalizer::digits($input);
        $s = (string) preg_replace('/[^0-9+]/u', '', $s);

        $hasPlus = str_starts_with($s, '+');
        $s = str_replace('+', '', $s);

        if ($hasPlus && str_starts_with($s, '98')) {
            $s = '0' . substr($s, 2);
        } elseif (str_starts_with($s, '0098')) {
            $s = '0' . substr($s, 4);
        } elseif (str_starts_with($s, '98') && strlen($s) === 12) {
            $s = '0' . substr($s, 2);
        } elseif (str_starts_with($s, '9') && strlen($s) === 10) {
            $s = '0' . $s;
        }

        return preg_match('/^09[0-9]{9}$/', $s) === 1 ? $s : null;
    }

    public static function mask(string $normalized): string
    {
        return substr($normalized, 0, 4) . '***' . substr($normalized, -4);
    }

    /** HMAC for logs; never log the raw phone number. */
    public static function hash(string $normalized): string
    {
        $pepper = (string) config('security.phone_pepper', '');

        if ($pepper === '') {
            if (app()->environment('production')) {
                throw new RuntimeException('PHONE_PEPPER is not configured.');
            }
            $pepper = 'insecure-local-pepper';
        }

        return hash_hmac('sha256', $normalized, $pepper);
    }
}