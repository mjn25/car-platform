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
 * A §4: settings registry — the only read/write path for settings.
 *
 * Read (A §4.5): key validity → settings.all cache (TTL 1 hour) → override
 * or registry default → cast to the declared type.
 * Write (A §4.6): only via this service; allowed key, cast and min/max/enum,
 * mandatory reason (>= 10 chars), requires_second_confirm only for the owner
 * role with a second confirmation, transaction (upsert + history + audit
 * log), cache cleared afterwards.
 */
final class Settings
{
    public const CACHE_KEY = 'settings.all';

    public const CACHE_TTL_SECONDS = 3600;

    public const REASON_MIN_CHARS = 10;

    public const SENSITIVE_MARKER = '[changed]';

    /**
     * A §4.5: read one setting, cast to the declared type.
     */
    public static function get(string $key): mixed
    {
        if (! SettingRegistry::has($key)) {
            // A §4.5: unknown key → exception in local/test, warning log and null in production.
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
     * All settings (registry defaults + database overrides), cast.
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
     * A §4.6: the write path — the only way to change a setting.
     *
     * @param  int|null  $adminId  null = system/seeder
     */
    public static function set(
        string $key,
        mixed $value,
        ?int $adminId,
        string $reason,
        bool $secondConfirmed = false,
    ): void {
        $definition = SettingRegistry::definition($key); // unknown key → exception (all environments)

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
            // Previous effective value: previous override or registry default (A-T04: old/new in history)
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

            // A §4.6: old/new values in meta; for sensitive keys only "[changed]".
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
     * Database overrides (key → decoded value) behind a full-array cache (A §4.5).
     *
     * @return array<string, mixed>
     */
    public static function overrides(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            return DB::table('settings')
                ->pluck('value', 'key')
                ->map(fn (mixed $raw): mixed => json_decode((string) $raw, true))
                ->all();
        });
    }

    /** Cast and validate a value against the registry definition. */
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
            // The type always comes from the registry; this branch exists for static analysis only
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
