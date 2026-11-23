<?php

namespace App\Modules\Identity\Contracts;

/**
 * B §3: the public contract of module Identity — find/type/status checks.
 * Events of the same contract: UserRegistered, UserLoggedIn,
 * UserStatusChanged, UserTypeChanged, TermsAccepted.
 */
interface UserDirectory
{
    public function find(int $id): ?UserRecord;

    public function findByPublicId(string $publicId): ?UserRecord;

    public function typeOf(UserRecord $user): string;

    public function isActive(UserRecord $user): bool;

    public function isVerified(UserRecord $user): bool;
}
