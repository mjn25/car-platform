<?php

namespace App\Modules\Admin\Support;

use App\Modules\Admin\Models\Admin;
use App\Modules\Core\Support\AdminPrivilege;

/**
 * C §4.6/§7.3: real owner detection — replaces the fail-closed
 * NullAdminPrivilege binding of module A once module C exists.
 */
final class OwnerPrivilege implements AdminPrivilege
{
    public function isOwner(?int $adminId): bool
    {
        if ($adminId === null) {
            return false;
        }

        $admin = Admin::find($adminId);

        return $admin !== null && $admin->isActive() && $admin->isOwner();
    }
}
