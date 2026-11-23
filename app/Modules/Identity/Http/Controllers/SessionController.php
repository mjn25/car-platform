<?php

namespace App\Modules\Identity\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * B §6.B5.7 (US-B-09): "log out other devices" — deletes every sessions row
 * of this user except the CURRENT session id. The session driver is the
 * database (B §4.5), so rows are revocable. No dedicated audit event exists
 * in the catalog for this, so none is recorded (no-invention rule).
 */
final class SessionController extends Controller
{
    public function logoutOthers(Request $request): RedirectResponse
    {
        $currentId = (string) $request->session()->getId();

        DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $currentId)
            ->delete();

        return redirect()->route('account.profile.form')->with('status', __('identity.account.others_logged_out'));
    }
}
