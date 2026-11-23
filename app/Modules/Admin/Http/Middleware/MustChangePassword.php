<?php

namespace App\Modules\Admin\Http\Middleware;

use App\Modules\Admin\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * C §6.2.6 (C-T07): while must_change_password is set, EVERY panel route is
 * closed — only the password change and the logout stay reachable.
 */
final class MustChangePassword
{
    private const EXEMPT_PATHS = ['admin/account/password', 'admin/logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->attributes->get('admin');

        if ($admin instanceof Admin
            && $admin->must_change_password
            && ! in_array($request->path(), self::EXEMPT_PATHS, true)) {
            return redirect()->route('admin.password.form');
        }

        return $next($request);
    }
}
