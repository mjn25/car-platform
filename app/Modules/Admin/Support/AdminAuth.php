<?php

namespace App\Modules\Admin\Support;

use App\Modules\Admin\Models\Admin;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

/**
 * C §5.2/§6.3: admin sessions live in their OWN table (admin_sessions) with
 * their OWN cookie (admin_session) — never in the end-user sessions table
 * (C-T03). No Laravel session store is involved for the final admin session.
 *
 * - idle minutes and max lifetime come from settings (C-T04)
 * - a disabled admin's row is destroyed on first access (C-T06)
 * - reauth_at tracks the last successful re-authentication (C §6.4)
 */
final class AdminAuth
{
    public const COOKIE = 'admin_session';

    public static function start(Admin $admin, string $ip): void
    {
        $sid = bin2hex(random_bytes(20)); // 40 hex chars

        DB::table('admin_sessions')->insert([
            'id' => $sid,
            'admin_id' => $admin->id,
            'ip' => $ip,
            'last_activity' => Carbon::now('UTC'),
            'reauth_at' => Carbon::now('UTC'),
            'created_at' => Carbon::now('UTC'),
        ]);

        Cookie::queue(Cookie::make(
            self::COOKIE,
            $sid,
            self::cookieLifetimeMinutes(),
            path: '/',
            secure: (bool) config('session.secure'),
            httpOnly: true,
            sameSite: 'lax'
        ));
    }

    /** Resolve the logged-in admin for this request, or null (and clean up). */
    public static function current(Request $request): ?Admin
    {
        $sid = (string) $request->cookie(self::COOKIE);
        if ($sid === '') {
            return null;
        }

        $row = DB::table('admin_sessions')->where('id', $sid)->first();
        if ($row === null) {
            return null;
        }

        $admin = Admin::find($row->admin_id);
        if ($admin === null || ! $admin->isActive()) {
            self::destroy($sid); // disabled admins lose their sessions (C-T06)

            return null;
        }

        $now = Carbon::now('UTC');
        $lastActivity = Carbon::parse($row->last_activity);
        $createdAt = Carbon::parse($row->created_at);

        if ($lastActivity->lt($now->copy()->subMinutes((int) Settings::get('admin.session_idle_minutes')))
            || $createdAt->lt($now->copy()->subHours((int) Settings::get('admin.session_max_hours')))) {
            self::destroy($sid); // idle or lifetime expired (C-T04)

            return null;
        }

        DB::table('admin_sessions')->where('id', $sid)->update(['last_activity' => $now]);

        return $admin;
    }

    public static function destroy(Request|string $requestOrSid): void
    {
        $sid = is_string($requestOrSid) ? $requestOrSid : (string) $requestOrSid->cookie(self::COOKIE);
        if ($sid !== '') {
            DB::table('admin_sessions')->where('id', $sid)->delete();
        }
        if (! is_string($requestOrSid)) {
            Cookie::queue(Cookie::forget(self::COOKIE));
        }
    }

    /** C §6.4: time of the last successful re-auth, or null. */
    public static function reauthAt(Request $request): ?Carbon
    {
        $sid = (string) $request->cookie(self::COOKIE);
        if ($sid === '') {
            return null;
        }
        $value = DB::table('admin_sessions')->where('id', $sid)->value('reauth_at');

        return $value !== null ? Carbon::parse($value) : null;
    }

    public static function markReauth(Request $request): void
    {
        $sid = (string) $request->cookie(self::COOKIE);
        if ($sid !== '') {
            DB::table('admin_sessions')->where('id', $sid)->update(['reauth_at' => Carbon::now('UTC')]);
        }
    }

    /** Delete every session row of an admin (password change / disable). */
    public static function destroyAll(int $adminId): void
    {
        DB::table('admin_sessions')->where('admin_id', $adminId)->delete();
    }

    /** C §10.16: log out every OTHER session, keeping the current one. */
    public static function destroyOthers(int $adminId, string $keepSid): void
    {
        DB::table('admin_sessions')
            ->where('admin_id', $adminId)
            ->where('id', '!=', $keepSid)
            ->delete();
    }

    private static function cookieLifetimeMinutes(): int
    {
        return (int) Settings::get('admin.session_max_hours') * 60;
    }
}
