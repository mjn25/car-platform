<?php

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Contracts\UserRecord;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * B §3: the concrete UserDirectory — the ONLY cross-module read entry point
 * over end-user accounts. Returns UserRecord DTOs; callers never see the
 * Eloquent model or technical fields (IP/UA).
 */
final class UserDirectoryService implements UserDirectory
{
    public function find(int $id): ?UserRecord
    {
        $user = User::withTrashed()->find($id);

        return $user !== null ? self::toRecord($user) : null;
    }

    public function findByPublicId(string $publicId): ?UserRecord
    {
        $user = User::withTrashed()->where('public_id', $publicId)->first();

        return $user !== null ? self::toRecord($user) : null;
    }

    public function typeOf(UserRecord $user): string
    {
        return $user->type;
    }

    public function isActive(UserRecord $user): bool
    {
        return $user->status === User::STATUS_ACTIVE && $user->deletedAt === null;
    }

    public function isVerified(UserRecord $user): bool
    {
        return $user->phoneVerified;
    }

    public static function toRecord(User $user): UserRecord
    {
        $profile = $user->type === User::TYPE_PERSONAL
            ? ['business_name' => null, 'address' => null, 'business_phone' => null, 'city_id' => null]
            : self::profileRow((int) $user->id);

        return new UserRecord(
            id: (int) $user->id,
            publicId: (string) $user->public_id,
            phone: (string) $user->phone,
            name: $user->name,
            type: (string) $user->type,
            status: (string) $user->status,
            statusReason: $user->status_reason,
            cityId: $user->city_id !== null ? (int) $user->city_id : null,
            verificationStatus: (string) ($user->verification_status ?? 'none'),
            lastLoginAt: $user->last_login_at?->format('Y-m-d H:i:s.u'),
            deletedAt: $user->deleted_at?->format('Y-m-d H:i:s.u'),
            phoneVerified: $user->phone_verified_at !== null,
            businessName: $profile['business_name'],
            businessAddress: $profile['address'],
            businessPhone: $profile['business_phone'],
            businessCityId: $profile['city_id'],
        );
    }

    /** @return array{business_name: ?string, address: ?string, business_phone: ?string, city_id: ?int} */
    private static function profileRow(int $userId): array
    {
        $row = DB::table('user_profiles')->where('user_id', $userId)->first();

        return [
            'business_name' => $row->business_name ?? null,
            'address' => $row->address ?? null,
            'business_phone' => $row->business_phone ?? null,
            'city_id' => ($row->city_id ?? null) !== null ? (int) $row->city_id : null,
        ];
    }
}
