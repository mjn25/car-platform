<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Database\Eloquent\Model;

/**
 * A §4.2: settings override table — string key, written only via the
 * Settings service.
 *
 * @see Settings
 */
final class Setting extends Model
{
    protected $table = 'settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['key', 'value', 'updated_by_admin_id', 'updated_at'];

    protected $casts = [
        'value' => 'array',
        'updated_at' => 'datetime:6',
    ];
}
