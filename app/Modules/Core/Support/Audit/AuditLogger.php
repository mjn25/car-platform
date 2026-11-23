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
 * A §5: append-only audit log with a hash chain.
 *
 * - Critical event: write failure throws, cancelling the surrounding
 *   operation (fail-closed).
 * - Non-critical event: write failure goes to the audit_fallback file and
 *   the operation continues; audit:replay imports it later (idempotent uid).
 */
final class AuditLogger
{
    private const CHAIN_LOCK_NAME = 'audit_chain';

    private const CHAIN_LOCK_WAIT_SECONDS = 2;

    /** prev_hash of the first chain row. */
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * A §5.2: record one event.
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

        $context = app(RequestContext::class);
        $payload = [
            'event' => $event,
            'actor' => ($actor ?? self::defaultActor())->toArray(),
            'subject' => $subject?->toArray(),
            'meta' => (object) $meta,
            'ip' => $context->ip(),
            'user_agent' => $context->userAgent(),
            'request_id' => $context->requestId(),
            'occurred_at' => CarbonImmutable::now('UTC'),
            'critical' => $critical,
            'uid' => null,
        ];

        try {
            self::write($payload);
        } catch (Throwable $e) {
            if ($critical) {
                // A §5.3: fail-closed — the operation itself is cancelled.
                throw $e;
            }

            self::toFallback($payload, $e);
        }
    }

    /**
     * Write one row inside the chain lock (A §5.4).
     * MySQL uses GET_LOCK (2s); other drivers use the transaction only.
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

    /**
     * A §5.4: row_hash = sha256 over pipe-joined chain fields.
     */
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

    /**
     * Canonical JSON: sorted keys, no spaces, UTF-8 without unicode escaping.
     *
     * @param  array<string, mixed>  $meta
     */
    public static function canonicalJson(array $meta): string
    {
        self::ksortRecursive($meta);

        return (string) json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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

    /**
     * A §5.5: banned keys and full-phone-like values are rejected
     * (exception in test, removal + warning in production).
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

        array_walk_recursive($meta, function ($value) use (&$problems): void {
            if (is_string($value) && preg_match('/^09\d{9}$/', Normalizer::digits($value)) === 1) {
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

            // Drop banned keys and continue with the remaining data.
            foreach (array_keys($meta) as $key) {
                if (in_array(strtolower($key), $banned, true)
                    || ! in_array($key, $allowed, true)) {
                    unset($meta[$key]);
                }
            }
        }

        return $meta;
    }

    /**
     * A §5.2: default actor — current admin or user; system for console
     * commands; guest otherwise. The admin guard arrives with module C.
     */
    private static function defaultActor(): Actor
    {
        if (config('auth.guards.admin') !== null) {
            $admin = Auth::guard('admin')->user();
            if ($admin !== null) {
                return Actor::admin((int) $admin->getAuthIdentifier());
            }
        }

        $user = Auth::guard('web')->user();
        if ($user !== null) {
            return Actor::user((int) $user->getAuthIdentifier());
        }

        if (app()->runningInConsole()) {
            return Actor::system();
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
