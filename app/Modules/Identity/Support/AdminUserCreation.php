<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Phone;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * C §10.3 (US-ADM-02, permission users.create): an admin opens an account
 * for someone who cannot run the OTP flow themselves (a showroom owner at
 * the counter, a phone without SMS). The account is born ACTIVE with a
 * verified phone — the admin vouches for the number — and the write is ONE
 * transaction (user + business profile) with a CRITICAL audit row, the
 * same way the self-registration records user.registered.
 *
 * The phone stays unique across live AND soft-deleted rows, exactly like
 * the OTP registration (B §6.B1): a reserved number can never be reissued.
 */
final class AdminUserCreation
{
    private function __construct() {}

    /**
     * @param  array<string, mixed>  $input  phone, type, name?, business_name?,
     *                                       address?, city_id?
     * @return array{user: User, phone: string}
     *
     * @throws RuntimeException with a lang key: the phone is invalid, taken,
     *                          the type unknown or the business fields missing
     */
    public static function create(int $adminId, array $input): array
    {
        $phone = Phone::normalize(Normalizer::digits((string) ($input['phone'] ?? '')));
        if ($phone === null) {
            throw new RuntimeException('identity.admin_create.invalid_phone');
        }

        $type = (string) ($input['type'] ?? '');
        if (! in_array($type, User::TYPES, true)) {
            throw new RuntimeException('identity.admin_create.invalid_type');
        }

        $isBusiness = $type !== User::TYPE_PERSONAL;
        $businessName = TextSanitize::text((string) ($input['business_name'] ?? ''));
        $address = TextSanitize::text((string) ($input['address'] ?? ''));
        $cityId = filled($input['city_id'] ?? null) ? (int) $input['city_id'] : null;

        if ($isBusiness) {
            if (mb_strlen($businessName) < 3 || mb_strlen($businessName) > 120) {
                throw new RuntimeException('identity.admin_create.business_name_required');
            }
            if ($cityId === null || $cityId < 1) {
                throw new RuntimeException('identity.admin_create.city_required');
            }
            if (in_array($type, [User::TYPE_SHOWROOM, User::TYPE_DEALERSHIP], true) && mb_strlen($address) < 10) {
                throw new RuntimeException('identity.admin_create.address_required');
            }
        }

        $taken = User::withTrashed()->where('phone', $phone)->exists();
        if ($taken) {
            throw new RuntimeException('identity.admin_create.phone_taken');
        }

        $name = $isBusiness ? null : TextSanitize::text((string) ($input['name'] ?? ''));

        $user = DB::transaction(function () use ($phone, $type, $isBusiness, $name, $businessName, $address, $cityId): User {
            $user = User::create([
                'name' => $name !== '' ? $name : null,
                'phone' => $phone,
                'phone_verified_at' => Carbon::now('UTC'),
                'type' => $type,
                'status' => User::STATUS_ACTIVE,
                'city_id' => $cityId,
            ]);

            if ($isBusiness) {
                DB::table('user_profiles')->insert([
                    'user_id' => (int) $user->id,
                    'business_name' => $businessName,
                    'address' => $address,
                    'city_id' => (int) $cityId,
                    'business_phone' => null, // written by module C (admin) only
                    'updated_at' => now(),
                ]);
            }

            return $user;
        });

        AuditLogger::record(
            'user.created_by_admin',
            Actor::admin($adminId),
            Subject::make('user', (int) $user->id),
            ['type' => $type],
            true
        );

        return ['user' => $user, 'phone' => $phone];
    }
}
