<?php

namespace App\Modules\Admin\Http\Middleware;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * C §6.2/§6.3/C-T08: guard for the whole /admin area (the IP allowlist runs
 * as its own middleware on the group, before this one).
 *
 * - a valid admin_session cookie resolves the admin; a pending 2FA flow
 *   (Laravel session, set at password success) may only reach the two-factor
 *   routes; a logged-in END USER gets 403; guests are redirected to login.
 */
final class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = AdminAuth::current($request);
        if ($admin !== null) {
            $request->attributes->set('admin', $admin);

            return $next($request);
        }

        $pending = $request->session()->get('admin.pending2fa');
        if (is_array($pending) && $this->isTwoFactorRoute($request)) {
            return $next($request); // enrollment/challenge pages stay reachable
        }

        if (is_array($pending) && ($pending['expires_at'] ?? 0) >= now()->getTimestamp()) {
            $route = ($pending['flow'] ?? 'challenge') === 'enroll'
                ? 'admin.2fa.setup.form'
                : 'admin.2fa.challenge.form';

            return redirect()->route($route);
        }

        // a logged-in end user must never learn whether /admin exists (C-T08)
        if ($request->user() !== null) {
            abort(403);
        }

        return redirect()->route('admin.login.form');
    }

    private function isTwoFactorRoute(Request $request): bool
    {
        return str_starts_with($request->path(), 'admin/two-factor');
    }
}
