<?php

namespace App\Modules\Ads\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * E §4.2: one ad image row (files land in S5; the table and the min/max
 * image counting are part of the submit pipeline already).
 *
 * @property int $ad_id
 * @property int $position
 */
final class AdImage extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $table = 'ad_images';

    protected $fillable = [
        'ad_id', 'disk', 'path_original', 'path_medium', 'path_thumb',
        'position', 'width', 'height', 'size_bytes', 'sha256', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime:6',
        ];
    }
}
