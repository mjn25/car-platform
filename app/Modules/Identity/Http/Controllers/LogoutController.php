<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * B §5/§6.B1: logout — POST only (CSRF). The session is invalidated (its id
 * is regenerated), the auth cookie cleared, and a NON-critical user.logout
 * audit row is written. The user lands on the login page.
 */
final class LogoutController extends Controller
{
    public function destroy(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->id;

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        AuditLogger::record(
            'user.logout',
            Actor::user($userId),
            Subject::make('user', $userId),
            [],
            false
        );

        return redirect()->route('login')->with('status', __('identity.flow.logged_out'));
    }
}
