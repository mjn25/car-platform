<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Phone;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Identity\Contracts\UserRecord;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * C §10.3: read-side queries for the ADMIN user list and file. Search and
 * filters map 1:1 to the C5 page; the full phone is returned only inside
 * UserRecord and module C masks it (Phone::mask) before display.
 */
final class UserAdminQuery
{
    /** End-user types (B §4.1) and statuses, exposed for admin UIs. */
    public const TYPES = User::TYPES;

    public const STATUSES = [User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_BANNED];

    /**
     * Filtered, newest-first user list (id DESC).
     * Filters: type, status, verified ('verified'|'unverified'), search
     * (full phone | last 4 digits | public_id | name substring).
     *
     * @param  array<string, mixed>  $filters
     * @return array{rows: list<UserRecord>, total: int}
     */
    public static function search(array $filters = [], int $perPage = 25, int $page = 1): array
    {
        $query = User::query();

        if (in_array($filters['type'] ?? null, User::TYPES, true)) {
            $query->where('type', $filters['type']);
        }
        if (in_array($filters['status'] ?? null, [User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_BANNED], true)) {
            $query->where('status', $filters['status']);
        }
        if (($filters['verified'] ?? null) === 'verified') {
            $query->whereNotNull('phone_verified_at');
        } elseif (($filters['verified'] ?? null) === 'unverified') {
            $query->whereNull('phone_verified_at');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $phone = Phone::normalize(Normalizer::digits($search));
            if ($phone !== null) {
                $query->where('phone', $phone);
            } elseif (preg_match('/^\d{4}$/', $search) === 1) {
                $query->where('phone', 'like', '%'.$search);
            } elseif (preg_match('/^[0-9A-Za-z]{26}$/', $search) === 1) {
                $query->where('public_id', $search);
            } else {
                $query->where('name', 'like', '%'.Normalizer::whitespace(Normalizer::letters($search)).'%');
            }
        }

        $total = (clone $query)->count();
        $rows = $query->orderByDesc('id')
            ->skip(max(0, ($page - 1) * $perPage))
            ->take($perPage)
            ->get()
            ->map(fn (User $user): UserRecord => UserDirectoryService::toRecord($user))
            ->all();

        return ['rows' => $rows, 'total' => $total];
    }

    /** Does this search text refer to a FULL phone number (logged in C)? */
    public static function isFullPhoneSearch(string $search): bool
    {
        return Phone::normalize(Normalizer::digits(trim($search))) !== null;
    }

    /**
     * Terms acceptances of one user (C §10.3) — WITHOUT technical IP/UA.
     *
     * @return list<object>
     */
    public static function acceptances(int $userId): array
    {
        return DB::table('terms_acceptances')
            ->where('user_id', $userId)
            ->orderByDesc('accepted_at')
            ->get(['type', 'version', 'body_sha256', 'accepted_at'])
            ->all();
    }

    /**
     * Active end-user sessions of one user (C §10.3) — WITHOUT IP/UA.
     *
     * @return list<object>
     */
    public static function sessions(int $userId): array
    {
        return DB::table('sessions')
            ->where('user_id', $userId)
            ->orderByDesc('last_activity')
            ->limit(20)
            ->get(['id', 'last_activity'])
            ->all();
    }

    /** C §10.0: registrations since the START of the current Tehran day. */
    public static function countRegisteredToday(): int
    {
        return (int) User::query()
            ->where('created_at', '>=', TehranClock::startOfDay())
            ->count();
    }

    /** C §10.0: OTP volume of the last 24h against the hourly global cap.
     *
     * @return array{sent_24h: int, cap_hourly: int}
     */
    public static function otpStatusLast24h(): array
    {
        return [
            'sent_24h' => (int) DB::table('otp_codes')
                ->where('created_at', '>=', now()->subDay())
                ->count(),
            'cap_hourly' => (int) Settings::get('otp.global_max_send_per_hour'),
        ];
    }
}
