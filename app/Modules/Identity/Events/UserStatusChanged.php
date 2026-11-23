<?php

namespace App\Modules\Identity\Events;

use App\Modules\Identity\Contracts\UserRecord;

/**
 * B §3: fired after a user's account status changed (admin action).
 */
final class UserStatusChanged
{
    public function __construct(
        public readonly UserRecord $user,
        public readonly string $from,
        public readonly string $to,
    ) {}
}
