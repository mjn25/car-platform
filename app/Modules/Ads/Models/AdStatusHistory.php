<?php

namespace App\Modules\Ads\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * E §4.3: append-only status history of an ad — no updates, no deletes,
 * survives the 24-month purge (no FK/cascade by design).
 *
 * @property int $ad_id
 * @property string $from_status
 * @property string $to_status
 */
final class AdStatusHistory extends Model
{
    public $timestamps = false;

    protected $table = 'ad_status_history';

    protected $fillable = [
        'ad_id', 'from_status', 'to_status', 'actor_type', 'actor_id',
        'rule_code', 'reason_public', 'reason_internal', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime:6',
        ];
    }

    protected static function booted(): void
    {
        self::updating(function (self $row): void {
            throw new RuntimeException('ad_status_history is append-only; row '.$row->id.' cannot be updated.');
        });

        self::deleting(function (self $row): void {
            throw new RuntimeException('ad_status_history is append-only; row '.$row->id.' cannot be deleted.');
        });
    }
}
