<?php

namespace App\Modules\Core\Support;

/**
 * A §4.6/§6.2: contract for detecting the owner-role admin for sensitive
 * operations (requires_second_confirm keys, publishing terms).
 *
 * The real implementation (owner role from spatie/permission + re-auth)
 * arrives with module C; the default implementation grants owner to nobody
 * (fail-closed).
 */
interface AdminPrivilege
{
    public function isOwner(?int $adminId): bool;
}
