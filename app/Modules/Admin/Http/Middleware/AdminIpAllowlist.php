<?php

namespace App\Modules\Admin\Http\Middleware;

use App\Modules\Core\Support\Settings\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * C §6.2.2 (C-T05): when admin.ip_allowlist is non-empty, any request from
 * an outside IP gets 404 on EVERY /admin route — before any credential
 * check. Applied at the top of the admin route group.
 */
final class AdminIpAllowlist
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowlist = (array) Settings::get('admin.ip_allowlist');

        if ($allowlist !== [] && ! in_array($request->ip(), $allowlist, true)) {
            abort(404); // indistinguishable from a missing page
        }

        return $next($request);
    }
}
