<?php

namespace App\Modules\Core\Support;

/**
 * Default implementation: no admin is the owner.
 * Until module C exists, operations requiring the owner role fail closed.
 */
final class NullAdminPrivilege implements AdminPrivilege
{
    public function isOwner(?int $adminId): bool
    {
        return false;
    }
}
