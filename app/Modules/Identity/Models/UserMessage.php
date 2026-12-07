<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A support message from the admin side (module C writes, module J
 * renders). There is no internal-note column on purpose: the user must
 * never see internal material (J-T10).
 */
final class UserMessage extends Model
{
    protected $table = 'user_messages';

    protected $guarded = [];
}
