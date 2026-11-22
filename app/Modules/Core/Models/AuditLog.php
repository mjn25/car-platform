<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A §۵.۷: مدل فقط‌افزودنی — فقط AuditLogger اجازه ساخت دارد و
 * update/delete روی آن ممنوع است (A-T07). حذف فقط با دستور audit:prune
 * از مسیر DB::table (خارج از رویدادهای Eloquent) مجاز است.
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

    /** وضعیت داخلی: فقط AuditLogger اجازه درج دارد. */
    public static bool $allowCreate = false;

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (! self::$allowCreate) {
                throw new LogicException('AuditLog rows can only be created via AuditLogger.');
            }
        });

        static::updating(function () {
            throw new LogicException('Audit logs are append-only (update forbidden).');
        });

        static::deleting(function () {
            throw new LogicException('Audit logs are append-only (delete forbidden via Eloquent).');
        });
    }
}
