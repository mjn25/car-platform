<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * B §6.B5.8 (US-B-08): an account whose status left `active` mid-session is
 * logged out on its next request. The internal status_reason is NOT shown
 * (open question 6 pending: separate user-facing reason); the user gets a
 * generic support message only. /logout stays reachable without this guard.
 */
final class EnsureUserActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status !== User::STATUS_ACTIVE) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('identity.account.inactive'));
        }

        return $next($request);
    }
}
