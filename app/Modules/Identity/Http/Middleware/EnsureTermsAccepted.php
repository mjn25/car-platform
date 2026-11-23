<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Core\Support\TermsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * B §6.B1 (B-T27): a logged-in user who has not accepted the current terms
 * version (requires_reacceptance) is held on the acceptance form and cannot
 * reach any other route until the acceptance is recorded.
 *
 * - Guests pass through (login/registration flow handles them).
 * - The acceptance form itself, the public terms/privacy pages, and logout
 *   stay reachable while the user is held (they need the texts to decide,
 *   and they must always be able to leave).
 */
final class EnsureTermsAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || TermsService::pendingFor($user)->isEmpty()) {
            return $next($request);
        }

        if ($request->routeIs('terms.accept.form', 'terms.accept', 'terms.current', 'terms.version', 'privacy.current', 'privacy.version', 'logout')) {
            return $next($request);
        }

        return redirect()->route('terms.accept.form');
    }
}
