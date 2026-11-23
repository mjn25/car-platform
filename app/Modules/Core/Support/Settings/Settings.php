<?php

namespace App\Modules\Core\Support\Settings;

use App\Modules\Core\Support\AdminPrivilege;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * A §۴: رجیستری تنظیمات — تنها مسیر خواندن/نوشتن تنظیمات.
 *
 * خواندن (A §۴.۵): اعتبار کلید → کش settings.all (TTL ۱ ساعت) → override یا پیش‌فرض → cast.
 * نوشتن (A §۴.۶): فقط از این سرویس؛ کلید مجاز، cast و min/max/enum، دلیل اجباری (≥۱۰ نویسه)،
 * requires_second_confirm فقط مالک + تأیید دوم، تراکنش (upsert + تاریخچه + لاگ حسابرسی)، پاک‌کردن کش.
 */
final class Settings
{
    public const CACHE_KEY = 'settings.all';

    public const CACHE_TTL_SECONDS = 3600;

    public const REASON_MIN_CHARS = 10;

    public const SENSITIVE_MARKER = '[changed]';

    /**
     * A §۴.۵: خواندن یک تنظیم با cast به نوع تعریف‌شده.
     */
    public static function get(string $key): mixed
    {
        if (! SettingRegistry::has($key)) {
            // A §۴.۵: کلید ناشناخته → استثنا در local/test، لاگ هشدار و null در production.
            if (app()->environment('testing', 'local')) {
                throw new RuntimeException(__('settings.errors.unknown_key', ['key' => $key]));
            }
            Log::warning("Unknown settings key [{$key}] — returning null.");

            return null;
        }

        $overrides = self::overrides();
        $raw = array_key_exists($key, $overrides)
            ? $overrides[$key]
            : SettingRegistry::definition($key)['default'];

        return self::cast($key, $raw);
    }

    /**
     * همه تنظیمات (پیش‌فرض‌ها + overrideهای دیتابیس) به‌صورت cast‌شده.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $overrides = self::overrides();

        $values = [];
        foreach (SettingRegistry::keys() as $key) {
            $values[$key] = self::cast(
                $key,
                array_key_exists($key, $overrides) ? $overrides[$key] : SettingRegistry::definition($key)['default']
            );
        }

        return $values;
    }

    /**
     * A §۴.۶: مسیر نوشتن — تنها راه تغییر تنظیمات.
     *
     * @param  int|null  $adminId  null = سیستم/seeder
     */
    public static function set(
        string $key,
        mixed $value,
        ?int $adminId,
        string $reason,
        bool $secondConfirmed = false,
    ): void {
        $definition = SettingRegistry::definition($key); // کلید ناشناخته → استثنا (هم محیط‌ها)

        $cast = self::cast($key, $value);

        self::assertReason($reason);

        if ($definition['requires_second_confirm']) {
            if (! $secondConfirmed) {
                throw new RuntimeException(__('settings.errors.second_confirm_required', ['key' => $key]));
            }
            if (! app(AdminPrivilege::class)->isOwner($adminId)) {
                throw new RuntimeException(__('settings.errors.owner_required', ['key' => $key]));
            }
        }

        DB::transaction(function () use ($key, $cast, $adminId, $reason, $definition): void {
            $oldRaw = DB::table('settings')->where('key', $key)->value('value');
            // مقدار قبلیِ مؤثر: override قبلی یا پیش‌فرض رجیستری (A-T04: old/new در تاریخچه)
            $oldValue = $oldRaw === null
                ? SettingRegistry::definition($key)['default']
                : json_decode((string) $oldRaw, true);
            $now = now('UTC');

            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => json_encode($cast, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_by_admin_id' => $adminId,
                    'updated_at' => $now->format('Y-m-d H:i:s.u'),
                ]
            );

            DB::table('settings_history')->insert([
                'key' => $key,
                'old_value' => $oldValue === null ? null : json_encode($oldValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'new_value' => json_encode($cast, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'changed_by_admin_id' => $adminId,
                'reason' => $reason,
                'changed_at' => $now->format('Y-m-d H:i:s.u'),
            ]);

            // A §۴.۶: مقدار قدیم/جدید در meta؛ برای sensitive فقط «تغییر کرد».
            $oldMeta = $definition['sensitive'] ? self::SENSITIVE_MARKER : $oldValue;
            $newMeta = $definition['sensitive'] ? self::SENSITIVE_MARKER : $cast;

            AuditLogger::record(
                'settings.changed',
                $adminId === null ? Actor::system() : Actor::admin($adminId),
                Subject::make('setting'),
                [
                    'key' => $key,
                    'old' => $oldMeta,
                    'new' => $newMeta,
                    'reason' => $reason,
                ],
                true
            );
        }, 3);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * overrideهای دیتابیس (کلید → مقدار رمزگشایی‌شده) با کش کامل (A §۴.۵).
     *
     * @return array<string, mixed>
     */
    public static function overrides(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            return DB::table('settings')
                ->pluck('value', 'key')
                ->map(fn (mixed $raw): mixed => json_decode((string) $raw, true))
                ->all();
        });
    }

    /** cast و اعتبارسنجی مقدار بر اساس تعریف رجیستری. */
    private static function cast(string $key, mixed $value): mixed
    {
        $definition = SettingRegistry::definition($key);

        $cast = match ($definition['type']) {
            'int' => self::castInt($key, $value),
            'bool' => self::castBool($key, $value),
            'string' => is_string($value) || is_numeric($value)
                ? (string) $value
                : throw new RuntimeException(__('settings.errors.invalid_type', ['key' => $key, 'type' => 'string'])),
            'json' => is_array($value)
                ? $value
                : throw new RuntimeException(__('settings.errors.invalid_type', ['key' => $key, 'type' => 'json'])),
            'enum' => self::castEnum($key, $value, $definition['enum']),
            // نوع از رجیستری ثابت می‌آید؛ این بازو فقط برای کامل‌بودن تحلیل ایستاست
            default => throw new RuntimeException(__('settings.errors.invalid_type', ['key' => $key, 'type' => (string) $definition['type']])),
        };

        if ($definition['type'] === 'int') {
            if ($definition['min'] !== null && $cast < $definition['min']) {
                throw new RuntimeException(__('settings.errors.below_min', ['key' => $key, 'min' => $definition['min']]));
            }
            if ($definition['max'] !== null && $cast > $definition['max']) {
                throw new RuntimeException(__('settings.errors.above_max', ['key' => $key, 'max' => $definition['max']]));
            }
        }

        return $cast;
    }

    private static function castInt(string $key, mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
            return (int) $value;
        }
        if (is_float($value) && floor($value) === $value) {
            return (int) $value;
        }

        throw new RuntimeException(__('settings.errors.invalid_type', ['key' => $key, 'type' => 'int']));
    }

    private static function castBool(string $key, mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (in_array($value, [0, 1, '0', '1', 'true', 'false', 'on', 'off'], true)) {
            return in_array($value, [1, '1', 'true', 'on'], true);
        }

        throw new RuntimeException(__('settings.errors.invalid_type', ['key' => $key, 'type' => 'bool']));
    }

    /**
     * @param  list<string>|null  $allowed
     */
    private static function castEnum(string $key, mixed $value, ?array $allowed): string
    {
        if (is_string($value) && $allowed !== null && in_array($value, $allowed, true)) {
            return $value;
        }

        throw new RuntimeException(__('settings.errors.invalid_enum', [
            'key' => $key,
            'values' => implode(', ', $allowed ?? []),
        ]));
    }

    private static function assertReason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < self::REASON_MIN_CHARS) {
            throw new RuntimeException(__('settings.errors.reason_required'));
        }
    }
}
