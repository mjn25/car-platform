<?php

namespace App\Modules\Admin\Http\Middleware;

use App\Modules\Admin\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * C §6.2.5 (C-T01): an admin without a CONFIRMED 2FA reaches no panel page —
 * only the enrollment pages (which the pending session already restricts to).
 */
final class EnsureAdminEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $request->attributes->get('admin');

        if (! $admin instanceof Admin || ! $admin->hasTwoFactor()) {
            return redirect()->route('admin.2fa.setup.form');
        }

        return $next($request);
    }
}
