<?php

namespace App\Modules\Admin\Http\Middleware;

use App\Modules\Admin\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * C §7.1: server-side permission gate for every content route of the panel.
 * The permission name is validated against the fixed catalog first, so a
 * typo in a route definition fails closed (403), not open.
 */
final class AdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $admin = $request->attributes->get('admin');

        if (! $admin instanceof Admin || ! $admin->can($permission)) {
            abort(403);
        }

        return $next($request);
    }
}
