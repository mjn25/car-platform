<?php

namespace App\Modules\Identity\Contracts;

/**
 * B §3: the public output contract of module Identity for other modules.
 * A flat, immutable record — consumers never touch Identity Eloquent models.
 *
 * Technical fields (IP/UA) are intentionally NOT part of the record (C §11).
 */
final class UserRecord
{
    public function __construct(
        public readonly int $id,
        public readonly string $publicId,
        public readonly string $phone,
        public readonly ?string $name,
        public readonly string $type,
        public readonly string $status,
        public readonly ?string $statusReason,
        public readonly ?int $cityId,
        public readonly string $verificationStatus,
        public readonly ?string $lastLoginAt,
        public readonly ?string $deletedAt,
        public readonly bool $phoneVerified,
        public readonly ?string $businessName,
        public readonly ?string $businessAddress,
        public readonly ?string $businessPhone,
        public readonly ?int $businessCityId,
    ) {}
}
