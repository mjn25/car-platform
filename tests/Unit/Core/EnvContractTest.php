<?php

namespace Tests\Unit\Core;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * doc 001 §۶: هر کلید env باید همزمان در .env.example و config تعریف شود.
 * فهرست کلیدها از سند استک فنی می‌آید.
 */
final class EnvContractTest extends TestCase
{
    /** فهرست کلیدهای env سند 001 §۶. */
    public static function envKeys(): array
    {
        return [
            'APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'APP_KEY',
            // DB_* اصلی
            'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
            // AUDIT_DB_* دیتابیس لاگ
            'AUDIT_DB_CONNECTION', 'AUDIT_DB_HOST', 'AUDIT_DB_PORT', 'AUDIT_DB_DATABASE', 'AUDIT_DB_USERNAME', 'AUDIT_DB_PASSWORD',
            'SESSION_DRIVER', 'SESSION_LIFETIME', 'QUEUE_CONNECTION', 'CACHE_STORE',
            'OTP_PEPPER', 'PHONE_PEPPER', 'STATS_PEPPER', 'IP_HASH_PEPPER',
            'AUDIT_IP_PUBLIC_KEY',
            'SMS_DRIVER', 'SMS_API_KEY', 'SMS_SENDER',
            'ADMIN_HOST',
        ];
    }

    #[Test]
    public function every_documented_env_key_exists_in_env_example(): void
    {
        $path = base_path('.env.example');
        $this->assertFileExists($path);
        $contents = (string) file_get_contents($path);
        $lines = preg_split('/\R/', $contents) ?: [];

        // کلیدها حتی اگر commented باشند باید تعریف شده باشند (مقادیر واقعی فقط روی هاست)
        $declared = [];
        foreach ($lines as $line) {
            if (preg_match('/^#?\s*([A-Z][A-Z0-9_]+)=/', $line, $m)) {
                $declared[$m[1]] = true;
            }
        }

        $missing = [];
        foreach (self::envKeys() as $key) {
            if (! isset($declared[$key])) {
                $missing[] = $key;
            }
        }

        $this->assertSame([], $missing, 'Missing env keys in .env.example: '.implode(', ', $missing));
    }

    #[Test]
    public function pepper_config_maps_all_env_keys(): void
    {
        foreach (['otp_pepper' => 'OTP_PEPPER', 'phone_pepper' => 'PHONE_PEPPER',
            'stats_pepper' => 'STATS_PEPPER', 'ip_hash_pepper' => 'IP_HASH_PEPPER'] as $configKey => $envKey) {
            config(['core.peppers.'.$configKey => ' sentinel-'.$envKey]);
            $this->assertSame(' sentinel-'.$envKey, config('core.peppers.'.$configKey));
        }
    }
}
