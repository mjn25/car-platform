<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Identity\Contracts\UserRecord;
use App\Modules\Identity\Events\UserStatusChanged;
use App\Modules\Identity\Events\UserTypeChanged;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * B §6.B7: the ONLY write path over user status/type, called by module C.
 * Transitions follow the B7 matrix exactly; every change deletes the user's
 * sessions immediately (B-T26), writes the critical audit row INSIDE the
 * transaction (fail-closed) and dispatches the documented event after commit.
 */
final class UserAdminService
{
    /** @var list<list<string>> [from, to] pairs allowed by B7 */
    private const TRANSITIONS = [
        [User::STATUS_ACTIVE, User::STATUS_SUSPENDED],
        [User::STATUS_SUSPENDED, User::STATUS_ACTIVE],
        [User::STATUS_ACTIVE, User::STATUS_BANNED],
        [User::STATUS_SUSPENDED, User::STATUS_BANNED],
        [User::STATUS_BANNED, User::STATUS_SUSPENDED],
    ];

    /** Exception message used for illegal B7 transitions. */
    public static function illegalTransition(string $from, string $to): RuntimeException
    {
        return new RuntimeException("illegal user status transition: {$from} → {$to}");
    }

    public function changeStatus(
        ?int $adminId,
        UserRecord $record,
        string $to,
        string $reason,
        string $reasonPublic,
    ): UserRecord {
        $user = User::query()->lockForUpdate()->findOrFail($record->id);
        $from = (string) $user->status;

        foreach (self::TRANSITIONS as [$allowedFrom, $allowedTo]) {
            if ($allowedFrom === $from && $allowedTo === $to) {
                $user->status = $to;
                $user->status_reason = $reason;
                $user->status_reason_public = $reasonPublic;
                $user->status_changed_at = now('UTC');

                DB::transaction(function () use ($user, $adminId, $from, $to, $reason): void {
                    $user->save();
                    // B-T26: every status change kills the user's sessions NOW
                    DB::table('sessions')->where('user_id', (int) $user->id)->delete();
                    AuditLogger::record(
                        'user.status_changed',
                        $adminId === null ? Actor::system() : Actor::admin($adminId),
                        Subject::make('user', (int) $user->id),
                        ['from' => $from, 'to' => $to, 'reason' => $reason],
                        true
                    );
                }, 3);

                event(new UserStatusChanged(UserDirectoryService::toRecord($user->fresh()), $from, $to));

                return UserDirectoryService::toRecord($user->fresh());
            }
        }

        throw self::illegalTransition($from, $to);
    }

    public function changeType(?int $adminId, UserRecord $record, string $to, string $reason): UserRecord
    {
        if (! in_array($to, User::TYPES, true)) {
            throw new RuntimeException('unknown user type');
        }

        $user = User::query()->lockForUpdate()->findOrFail($record->id);
        $from = (string) $user->type;
        $user->type = $to;

        DB::transaction(function () use ($user, $adminId, $from, $to, $reason): void {
            $user->save();
            AuditLogger::record(
                'user.type_changed',
                $adminId === null ? Actor::system() : Actor::admin($adminId),
                Subject::make('user', (int) $user->id),
                ['from' => $from, 'to' => $to, 'reason' => $reason],
                true
            );
        }, 3);

        event(new UserTypeChanged(UserDirectoryService::toRecord($user->fresh()), $from, $to));

        return UserDirectoryService::toRecord($user->fresh());
    }
}
