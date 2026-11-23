<?php

namespace App\Modules\Admin\Support;

use App\Modules\Admin\Models\Admin;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * C §6.4 (Re-auth): sensitive operations need a FRESH password (and 2FA by
 * configuration) within admin.reauth_minutes. The window opened by the login
 * itself or by any prior verified re-auth counts; otherwise the form must
 * carry the current password.
 */
final class Reauth
{
    /** Is there a recent verified re-auth for this admin session? */
    public static function windowOpen(Request $request): bool
    {
        $at = AdminAuth::reauthAt($request);
        if ($at === null) {
            return false;
        }

        return $at->gt(now('UTC')->subMinutes((int) Settings::get('admin.reauth_minutes')));
    }

    /**
     * Passes when the window is open, or the request carries the correct
     * current password (which then refreshes the window and is logged).
     */
    public static function passes(Request $request, Admin $admin): bool
    {
        if (self::windowOpen($request)) {
            return true;
        }

        $password = (string) $request->input('current_password');
        if ($password !== '' && Hash::check($password, $admin->password)) {
            AdminAuth::markReauth($request);
            AuditLogger::record(
                'admin.reauth_passed',
                Actor::admin((int) $admin->id),
                Subject::make('admin', (int) $admin->id),
                [],
                false
            );

            return true;
        }

        return false;
    }
}
