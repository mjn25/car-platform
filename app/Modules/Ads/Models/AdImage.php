<?php

namespace App\Modules\Ads\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * E §4.2: one ad image row. The three paths point into the public_media
 * disk (E §9.3); deleted_at is set by the owner's remove — the files stay
 * until the purge of module L (E §9.2/§9.4).
 *
 * @property int $id
 * @property int $ad_id
 * @property string $disk
 * @property string $path_original
 * @property string $path_medium
 * @property string $path_thumb
 * @property int $position
 * @property int $width
 * @property int $height
 * @property int $size_bytes
 * @property string $sha256
 * @property string $created_at
 * @property string|null $deleted_at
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
