<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A §5.7: append-only model — rows are created only by AuditLogger (via
 * query builder, outside Eloquent events); update/delete through Eloquent
 * is forbidden (A-T07). Deletion happens only via audit:prune on the query
 * builder, the single documented pruning path.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
        'occurred_at' => 'datetime:6',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            throw new LogicException('AuditLog rows can only be created via AuditLogger.');
        });

        static::updating(function (): void {
            throw new LogicException('Audit logs are append-only (update forbidden).');
        });

        static::deleting(function (): void {
            throw new LogicException('Audit logs are append-only (delete forbidden via Eloquent).');
        });
    }
}
