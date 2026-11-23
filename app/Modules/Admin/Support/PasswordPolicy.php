<?php

namespace App\Modules\Admin\Support;

use App\Modules\Core\Support\Settings\Settings;

/**
 * C §5.1/§6.1 (C-T07): admin password policy — length from settings and a
 * blocklist of common passwords. No fixed password anywhere (C-T09).
 */
final class PasswordPolicy
{
    /** @var list<string> */
    private const COMMON = [
        'password', 'password1', 'password123', 'password123456', '123456', '1234567', '12345678',
        '123456789', '1234567890', '12345678901', '123456789012', 'qwerty',
        'qwerty123', 'qwertyuiop', 'admin', 'admin123', 'admin1234',
        'administrator', 'letmein', 'welcome', 'iloveyou', 'azerty123456',
    ];

    /** @return list<string> violation messages (empty = acceptable) */
    public static function violations(string $password): array
    {
        $violations = [];
        $min = (int) Settings::get('admin.password_min_length');

        if (mb_strlen($password) < $min) {
            $violations[] = __('admin.password.too_short', ['min' => $min]);
        }

        if (in_array(strtolower($password), self::COMMON, true)) {
            $violations[] = __('admin.password.common');
        }

        return $violations;
    }
}
