<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Reauth;
use App\Modules\Admin\Support\RecoveryCodes;
use App\Modules\Core\Support\Audit\AuditQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * C §10.16 (C15 "My account"): session list, own login history,
 * recovery-code regeneration (Re-auth, shown exactly once) and logging out
 * every other session. Own-account routes carry no admin.permission gate
 * (C-T31 exception list), like the password change.
 */
final class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $this->admin($request);
        $currentSid = (string) $request->cookie(AdminAuth::COOKIE);

        $sessions = DB::table('admin_sessions')
            ->where('admin_id', (int) $admin->id)
            ->orderByDesc('last_activity')
            ->limit(20)
            ->get(['id', 'ip', 'created_at', 'last_activity']);

        $logins = AuditQuery::latest([
            'event' => 'admin.login',
            'actor_type' => 'admin',
            'actor_id' => (int) $admin->id,
        ], 10);

        return view('admin.account', [
            'admin' => $admin,
            'sessions' => $sessions,
            'currentSid' => $currentSid,
            'logins' => $logins,
        ]);
    }

    /** C §10.16: regenerate recovery codes — Re-auth, shown exactly ONCE. */
    public function regenerateRecoveryCodes(Request $request): View|RedirectResponse
    {
        $admin = $this->admin($request);

        if (! Reauth::passes($request, $admin)) {
            return back()->with('error', __('admin.account.reauth_required'));
        }

        $codes = RecoveryCodes::generate();
        $admin->two_factor_recovery_codes = $codes['hashes'];
        $admin->save();

        return view('admin.recovery-codes', ['codes' => $codes['plain']]);
    }

    /** C §10.16: end every other session of mine, keep the current one. */
    public function logoutOthers(Request $request): RedirectResponse
    {
        $admin = $this->admin($request);

        AdminAuth::destroyOthers((int) $admin->id, (string) $request->cookie(AdminAuth::COOKIE));

        return redirect()->route('admin.account')->with('status', __('admin.account.others_logged_out'));
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        \assert($admin instanceof Admin);

        return $admin;
    }
}
