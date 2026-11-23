<?php

namespace App\Modules\Ads\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * E §4.5: one bump () — the daily quota counter for F. Created in S7.
 *
 * @property int $ad_id
 * @property int $user_id
 */
final class AdBump extends Model
{
    public $timestamps = false;

    protected $table = 'ad_bumps';

    protected $fillable = ['ad_id', 'user_id', 'bumped_at'];

    protected function casts(): array
    {
        return [
            'bumped_at' => 'datetime:6',
        ];
    }
}
