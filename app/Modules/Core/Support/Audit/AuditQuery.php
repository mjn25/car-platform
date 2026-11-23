<?php

namespace App\Modules\Core\Support\Audit;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A §5: the ONLY read path over audit_logs for other modules (dashboards).
 * Filters map 1:1 onto the C11 page; the query is SELECT-only — audit rows
 * can never be modified here (append-only is enforced on the model).
 *
 * @see AuditLogger
 */
final class AuditQuery
{
    /**
     * Filtered, newest-first rows (C §10.14). Accepted filters: event,
     * actor_type, actor_id, subject_type, subject_id, request_id, from, to
     * (Carbon, UTC).
     *
     * @param  array<string, mixed>  $filters
     * @return list<object>
     */
    public static function latest(array $filters = [], int $limit = 25, int $offset = 0): array
    {
        return self::apply($filters)
            ->orderByDesc('id')
            ->limit($limit)
            ->offset($offset)
            ->get()
            ->all();
    }

    /** @param  array<string, mixed>  $filters */
    public static function count(array $filters = []): int
    {
        return (int) self::apply($filters)->count();
    }

    /** Rows of one or more event types within a time window (home cards, C §10.0).
     *
     * @param  list<string>  $events
     */
    public static function countByEvents(array $events, ?Carbon $since = null, ?Carbon $until = null): int
    {
        $query = DB::table('audit_logs')->whereIn('event_type', $events);
        if ($since !== null) {
            $query->where('occurred_at', '>=', $since->format('Y-m-d H:i:s.u'));
        }
        if ($until !== null) {
            $query->where('occurred_at', '<', $until->format('Y-m-d H:i:s.u'));
        }

        return (int) $query->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private static function apply(array $filters): Builder
    {
        $query = DB::table('audit_logs');

        foreach (['event' => 'event_type', 'actor_type' => 'actor_type', 'subject_type' => 'subject_type', 'request_id' => 'request_id'] as $key => $column) {
            $value = $filters[$key] ?? null;
            if (is_string($value) && $value !== '') {
                $query->where($column, $value);
            }
        }

        foreach (['actor_id', 'subject_id'] as $key) {
            $value = $filters[$key] ?? null;
            if (is_numeric($value)) {
                $query->where($key, (int) $value);
            }
        }

        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            $value = $filters[$key] ?? null;
            if ($value instanceof Carbon) {
                $query->where('occurred_at', $operator, $value->format('Y-m-d H:i:s.u'));
            }
        }

        return $query;
    }
}
