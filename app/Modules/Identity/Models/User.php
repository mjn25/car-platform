<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * B §4.1: end-user account (module C admins live in their own tables/guard).
 *
 * - identity = phone + OTP; phone_verified_at is always set at creation.
 * - public_id (ULID) is the public-safe identifier for URLs/APIs; the bigint
 *   id stays internal.
 * - soft-deleted users keep their reserved phone number (unique across
 *   deleted rows too).
 */
final class User extends Authenticatable
{
    use SoftDeletes;

    public const TYPE_PERSONAL = 'personal';

    public const TYPE_SHOWROOM = 'showroom';

    public const TYPE_DEALERSHIP = 'dealership';

    public const TYPE_BROKER = 'broker';

    public const TYPES = [
        self::TYPE_PERSONAL,
        self::TYPE_SHOWROOM,
        self::TYPE_DEALERSHIP,
        self::TYPE_BROKER,
    ];

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_BANNED = 'banned';

    protected $table = 'users';

    protected $fillable = [
        'name',
        'phone',
        'phone_verified_at',
        'type',
        'status',
        'status_reason',
        'city_id',
        'verification_status',
        'last_login_at',
        'last_login_ip',
    ];

    protected $casts = [
        'phone_verified_at' => 'datetime:6',
        'status_changed_at' => 'datetime:6',
        'last_login_at' => 'datetime:6',
    ];

    protected static function booted(): void
    {
        self::creating(function (self $user): void {
            $user->public_id ??= (string) Str::ulid();
        });
    }
}
