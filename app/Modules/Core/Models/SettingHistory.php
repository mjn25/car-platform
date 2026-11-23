<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A §۴.۲: تاریخچه تنظیمات — فقط‌افزودنی (هیچ update/delete مجاز نیست).
 */
final class SettingHistory extends Model
{
    protected $table = 'settings_history';

    public $timestamps = false;

    protected $fillable = [
        'key',
        'old_value',
        'new_value',
        'changed_by_admin_id',
        'reason',
        'changed_at',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
        'changed_at' => 'datetime:6',
    ];

    protected static function booted(): void
    {
        // فقط‌افزودنی (A §۴.۲)
        self::updating(fn () => throw new \LogicException('settings_history is append-only.'));
        self::deleting(fn () => throw new \LogicException('settings_history is append-only.'));
    }
}
