<?php

namespace App\Modules\Ads\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * E §4.4: revision snapshots (fields BEFORE the change + image id list).
 * Kind: edit | admin_edit | resubmit. Removed with the purge (contains ad text).
 *
 * @property int $ad_id
 * @property string $kind
 */
final class AdRevision extends Model
{
    public $timestamps = false;

    protected $table = 'ad_revisions';

    protected $fillable = [
        'ad_id', 'kind', 'snapshot', 'changed_fields', 'changed_by_type', 'changed_by_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'changed_fields' => 'array',
            'created_at' => 'datetime:6',
        ];
    }
}
