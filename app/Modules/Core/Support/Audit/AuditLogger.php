<?php

namespace App\Modules\Core\Support\Audit;

use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\RequestContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * A §۵: لاگ حسابرسی فقط‌افزودنی با زنجیره هش.
 *
 * - رویداد بحرانی: شکست نوشتن → استثنا (عملیات لغو می‌شود، fail-closed).
 * - رویداد غیربحرانی: شکست نوشتن → فایل audit_fallback و ادامه عملیات؛
 *   دستور audit:replay بعداً واردش می‌کند (ایدمپوتنت با uid).
 */
final class AuditLogger
{
    private const CHAIN_LOCK_NAME = 'audit_chain';

    private const CHAIN_LOCK_WAIT_SECONDS = 2;

    /** prev_hash ردیف اول زنجیره. */
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * A §۵.۲: ثبت یک رویداد.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function record(
        string $event,
        ?Actor $actor = null,
        ?Subject $subject = null,
        array $meta = [],
        ?bool $critical = null,
    ): void {
        if (! EventCatalog::exists($event)) {
            if (app()->environment('testing', 'local')) {
                throw new RuntimeException("Unknown audit event [{$event}] — not in catalog.");
            }
            Log::error("Unknown audit event [{$event}] — dropped.");

            return;
        }

        $critical ??= EventCatalog::isCritical($event);
        $meta = self::sanitizeMeta($event, $meta);

        $payload = [
            'event' => $event,
            'actor' => ($actor ?? self::defaultActor())->toArray(),
            'subject' => $subject?->toArray(),
            'meta' => (object) $meta,
            'ip' => app(RequestContext::class)->ip(),
            'user_agent' => app(RequestContext::class)->userAgent(),
            'request_id' => app(RequestContext::class)->requestId(),
            'occurred_at' => CarbonImmutable::now('UTC'),
            'critical' => $critical,
            'uid' => null,
        ];

        try {
            self::write($payload);
        } catch (Throwable $e) {
            if ($critical) {
                // A §۵.۳: fail-closed — خود عملیات هم لغو می‌شود.
                throw $e;
            }

            self::toFallback($payload, $e);
        }
    }

    /**
     * نوشتن ردیف داخل قفل زنجیره (A §۵.۴).
     * روی MySQL با GET_LOCK (۲ ثانیه)؛ روی درایورهای دیگر داخل تراکنش.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function write(array $payload): void
    {
        $usesGetLock = DB::connection()->getDriverName() === 'mysql';

        DB::beginTransaction();

        try {
            if ($usesGetLock) {
                $lock = DB::selectOne('SELECT GET_LOCK(?, ?) AS acquired', [
                    self::CHAIN_LOCK_NAME,
                    self::CHAIN_LOCK_WAIT_SECONDS,
                ]);
                if (! $lock || (int) $lock->acquired !== 1) {
                    throw new RuntimeException('Audit chain lock timeout after '.self::CHAIN_LOCK_WAIT_SECONDS.'s.');
                }
            }

            $head = DB::table('audit_chain_head')->where('id', 1)->lockForUpdate()->first();

            if ($head === null) {
                throw new RuntimeException('Audit chain head is missing.');
            }

            $prevHash = $head->last_hash;
            $metaJson = self::canonicalJson((array) $payload['meta']);

            $id = DB::table('audit_logs')->insertGetId([
                'occurred_at' => $payload['occurred_at']->format('Y-m-d H:i:s.u'),
                'request_id' => $payload['request_id'],
                'event_type' => $payload['event'],
                'actor_type' => $payload['actor']['type'],
                'actor_id' => $payload['actor']['id'],
                'subject_type' => $payload['subject']['type'] ?? null,
                'subject_id' => $payload['subject']['id'] ?? null,
                'ip' => $payload['ip'],
                'user_agent' => $payload['user_agent'],
                'meta' => json_encode($payload['meta'], JSON_UNESCAPED_UNICODE),
                'prev_hash' => $prevHash,
                'row_hash' => '',
                'uid' => $payload['uid'],
            ]);

            $rowHash = self::hashRow($prevHash, $id, $payload['occurred_at']->format('Y-m-d H:i:s.u'),
                $payload['event'], $payload['actor']['type'], $payload['actor']['id'],
                $payload['subject']['type'] ?? null, $payload['subject']['id'] ?? null,
                $payload['ip'], $metaJson);

            DB::table('audit_logs')->where('id', $id)->update(['row_hash' => $rowHash]);

            DB::table('audit_chain_head')->where('id', 1)->update([
                'last_id' => $id,
                'last_hash' => $rowHash,
                'updated_at' => CarbonImmutable::now('UTC'),
            ]);

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            if ($usesGetLock) {
                DB::statement('SELECT RELEASE_LOCK(?)', [self::CHAIN_LOCK_NAME]);
            }
        }
    }

    /** JSON کانونیکال: کلیدهای مرتب، بدون فاصله، UTF-8 بدون escape. */
    public static function hashRow(
        string $prevHash,
        int $id,
        string $occurredAt,
        string $eventType,
        string $actorType,
        ?int $actorId,
        ?string $subjectType,
        ?int $subjectId,
        ?string $ip,
        string $metaJson,
    ): string {
        return hash('sha256', implode('|', [
            $prevHash,
            (string) $id,
            $occurredAt,
            $eventType,
            $actorType,
            $actorId === null ? '' : (string) $actorId,
            $subjectType ?? '',
            $subjectId === null ? '' : (string) $subjectId,
            $ip ?? '',
            $metaJson,
        ]));
    }

    /** JSON کانونیکال: کلیدهای مرتب، بدون فاصله، UTF-8 بدون escape.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function canonicalJson(array $meta): string
    {
        self::ksortRecursive($meta);

        return json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $array
     */
    private static function ksortRecursive(array &$array): void
    {
        ksort($array);
        foreach ($array as &$value) {
            if (is_array($value)) {
                self::ksortRecursive($value);
            }
        }
    }

    /** A §۵.۵: کلیدهای ممنوع و مقادیر شبیه شماره کامل.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private static function sanitizeMeta(string $event, array $meta): array
    {
        $allowed = EventCatalog::allowedMetaKeys($event);
        $banned = EventCatalog::BANNED_META_KEYS;
        $testEnv = app()->environment('testing', 'local');
        $problems = [];

        foreach (array_keys($meta) as $key) {
            if (in_array(strtolower($key), $banned, true)) {
                $problems[] = "banned key [{$key}]";
            } elseif (! in_array($key, $allowed, true)) {
                $problems[] = "key [{$key}] not allowed for event [{$event}]";
            }
        }

        array_walk_recursive($meta, function ($value) use (&$problems) {
            if (is_string($value) && preg_match('/^09\d{9}$/', Normalizer::digits($value))) {
                $problems[] = 'value looks like a full mobile number';
            }
        });

        if ($problems !== []) {
            if ($testEnv) {
                throw new RuntimeException('Audit meta rejected: '.implode(', ', $problems));
            }

            foreach ($problems as $problem) {
                Log::warning("Audit meta sanitized: {$problem}");
            }

            // حذف کلیدهای ممنوع و ادامه با باقی داده
            foreach (array_keys($meta) as $key) {
                if (in_array(strtolower($key), $banned, true)
                    || ! in_array($key, $allowed, true)) {
                    unset($meta[$key]);
                }
            }
        }

        return $meta;
    }

    private static function defaultActor(): Actor
    {
        if (app()->runningInConsole() && app()->environment('testing') === false) {
            // دستورات سیستم
            if (Auth::guard('web')->user() === null && Auth::guard('admin')->user() === null) {
                return Actor::system();
            }
        }

        if ($user = Auth::guard('admin')->user()) {
            return Actor::admin($user->getAuthIdentifier());
        }

        if ($user = Auth::guard('web')->user()) {
            return Actor::user($user->getAuthIdentifier());
        }

        return Actor::guest();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function toFallback(array $payload, Throwable $error): void
    {
        $payload['uid'] = $payload['uid'] ?? (string) str()->uuid();
        $payload['fallback_error'] = $error->getMessage();
        $payload['fallback_at'] = CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u');

        file_put_contents(
            storage_path('logs/audit-fallback.log'),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        Log::warning('Audit event written to fallback: '.$error->getMessage());
    }
}
