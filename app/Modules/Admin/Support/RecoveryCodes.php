<?php

namespace App\Modules\Admin\Support;

use App\Modules\Identity\Support\TextSanitize;

/**
 * C §6.2.5 / C-T10: 8 one-time recovery codes; only sha256 hashes are
 * stored, a consumed code is removed from the list.
 */
final class RecoveryCodes
{
    public const COUNT = 8;

    /** @return array{plain: list<string>, hashes: list<string>} */
    public static function generate(): array
    {
        $plain = [];
        $hashes = [];
        for ($i = 0; $i < self::COUNT; $i++) {
            $code = '';
            for ($j = 0; $j < 2; $j++) {
                if ($j > 0) {
                    $code .= '-';
                }
                for ($k = 0; $k < 4; $k++) {
                    $code .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
                }
            }
            $plain[] = $code;
            $hashes[] = hash('sha256', $code);
        }

        return ['plain' => $plain, 'hashes' => $hashes];
    }

    /**
     * Consume a code: returns the remaining hash list, or null when the
     * code does not match / was already used.
     *
     * @param  list<string>  $hashes
     * @return list<string>|null
     */
    public static function consume(string $input, array $hashes): ?array
    {
        $normalized = TextSanitize::text($input);
        if ($normalized === null) {
            return null;
        }
        $normalized = strtoupper(preg_replace('/\s+/', '', $normalized) ?? '');
        $hash = hash('sha256', $normalized);

        foreach ($hashes as $i => $existing) {
            if (hash_equals($existing, $hash)) {
                unset($hashes[$i]);

                return array_values($hashes);
            }
        }

        return null;
    }
}
