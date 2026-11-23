<?php

namespace App\Modules\Identity\Events;

use App\Modules\Identity\Contracts\UserRecord;

/**
 * B §3: fired after a user's type changed (owner action via C §10.3).
 */
final class UserTypeChanged
{
    public function __construct(
        public readonly UserRecord $user,
        public readonly string $from,
        public readonly string $to,
    ) {}
}
