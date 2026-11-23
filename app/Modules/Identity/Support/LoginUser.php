<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * B §6.B5: the one place the "login" steps live — regenerate the session id
 * (session fixation), login, last_login update, user.login audit log.
 */
final class LoginUser
{
    public static function at(Request $request, User $user): void
    {
        $request->session()->regenerate();
        auth()->login($user, remember: false);

        $user->forceFill([
            'last_login_at' => Carbon::now('UTC'),
            'last_login_ip' => (string) $request->ip(),
        ])->save();

        AuditLogger::record(
            'user.login',
            Actor::user((int) $user->id),
            Subject::make('user', (int) $user->id),
            [],
            false
        );
    }
}
