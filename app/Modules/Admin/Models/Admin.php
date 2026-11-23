<?php

namespace App\Modules\Admin\Models;

use App\Modules\Admin\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * C §5.1: an admin account — separate from App\Models\User (end users).
 *
 * - password: bcrypt via hashed cast; two_factor_secret: encrypted at rest;
 *   recovery codes: sha256 hashes of one-time codes (never plaintext).
 * - until two_factor_confirmed_at is set the admin has NO panel access
 *   (C §6.2.5, C-T01).
 * - permissions come from the fixed catalog: the owner role always holds
 *   everything; other roles map through admin_role_permissions.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $must_change_password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_confirmed_at
 * @property list<string>|null $two_factor_recovery_codes
 * @property string $status
 * @property string|null $last_login_at
 * @property string|null $last_login_ip
 */
final class Admin extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_DISABLED = 'disabled';

    protected $fillable = [
        'name',
        'email',
        'password',
        'must_change_password',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'two_factor_recovery_codes',
        'status',
        'last_login_at',
        'last_login_ip',
        'created_by_admin_id',
    ];

    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime:6',
            'last_login_at' => 'datetime:6',
            'must_change_password' => 'boolean',
            'deleted_at' => 'datetime:6',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null
            && $this->two_factor_confirmed_at !== null;
    }

    /** @return list<string> */
    public function roleNames(): array
    {
        $rows = DB::table('admin_role_assignments as a')
            ->join('admin_roles as r', 'r.id', '=', 'a.role_id')
            ->where('a.admin_id', $this->id)
            ->pluck('r.name');

        return $rows->all();
    }

    public function hasRole(string $name): bool
    {
        return in_array($name, $this->roleNames(), true);
    }

    public function isOwner(): bool
    {
        return $this->hasRole('owner');
    }

    /** Assign a role (owner panel C14 / command; validated by the caller). */
    public function assignRole(string $roleName): void
    {
        $roleId = (int) DB::table('admin_roles')->where('name', $roleName)->value('id');
        if ($roleId === 0) {
            throw new \RuntimeException("unknown admin role: {$roleName}");
        }

        DB::table('admin_role_assignments')->insertOrIgnore([
            'admin_id' => $this->id,
            'role_id' => $roleId,
            'created_at' => now(),
        ]);
    }

    /** C14: replace the single role of this admin (caller validates guards). */
    public function syncRole(string $roleName): void
    {
        $roleId = (int) DB::table('admin_roles')->where('name', $roleName)->value('id');
        if ($roleId === 0) {
            throw new \RuntimeException("unknown admin role: {$roleName}");
        }

        DB::transaction(function () use ($roleId): void {
            DB::table('admin_role_assignments')->where('admin_id', $this->id)->delete();
            DB::table('admin_role_assignments')->insertOrIgnore([
                'admin_id' => $this->id,
                'role_id' => $roleId,
                'created_at' => now(),
            ]);
        });
    }

    /** C14: number of ACTIVE admins holding the owner role. */
    public static function activeOwnerCount(): int
    {
        return (int) DB::table('admin_role_assignments as a')
            ->join('admins as ad', 'ad.id', '=', 'a.admin_id')
            ->join('admin_roles as r', 'r.id', '=', 'a.role_id')
            ->where('r.name', 'owner')
            ->where('ad.status', self::STATUS_ACTIVE)
            ->distinct()
            ->count('a.admin_id');
    }

    /** C §7.1: server-side permission check (never UI-only). */
    public function can(string $permission): bool
    {
        if (! PermissionCatalog::exists($permission)) {
            return false;
        }

        if ($this->isOwner()) {
            return true;
        }

        $granted = DB::table('admin_role_permissions as p')
            ->join('admin_role_assignments as a', 'a.role_id', '=', 'p.role_id')
            ->where('a.admin_id', $this->id)
            ->where('p.permission', $permission)
            ->exists();

        return $granted;
    }
}
