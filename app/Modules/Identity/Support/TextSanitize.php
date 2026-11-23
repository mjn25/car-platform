<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Normalizer;

/**
 * B §6.B1 step 2: free-text hygiene shared by the identity forms —
 * normalize letters/whitespace, strip HTML, remove control characters.
 */
final class TextSanitize
{
    public static function text(mixed $value): ?string
    {
        $s = is_string($value) ? $value : '';
        $s = Normalizer::letters(strip_tags($s));
        $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s) ?? '';
        $s = trim(Normalizer::whitespace($s));

        return $s === '' ? null : $s;
    }
}
