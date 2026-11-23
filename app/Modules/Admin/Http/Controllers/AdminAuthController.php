<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\PasswordPolicy;
use App\Modules\Admin\Support\RecoveryCodes;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * C §6 (C1): admin authentication — email + password, then MANDATORY 2FA.
 *
 * - login: per-email AND per-IP lockout, identical message for existing and
 *   nonexistent emails (C-T02), disabled accounts answer the same (C §6.2.3),
 *   failure logs carry a hashed coarse reason only (no email — C §12).
 * - after the password step the flow lives in a 10-minute pending session:
 *   enrollment (no 2FA yet, C-T01) or challenge (TOTP ±1 or one-time
 *   recovery code, C-T10; 5 failures → lock, C §6.2.5).
 * - success: a FRESH admin_sessions row + the separate admin_session cookie
 *   (C-T03), last_login update and an admin.login audit row.
 */
final class AdminAuthController extends Controller
{
    private const PENDING_TTL_SECONDS = 600; // 10 minutes [assumption]

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (AdminAuth::current($request) !== null) {
            return redirect()->route('admin.home');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $email = mb_strtolower(trim((string) $request->input('email')));
        $max = (int) Settings::get('admin.login_max_failures');
        $lockMinutes = (int) Settings::get('admin.login_lock_minutes');
        $emailKey = 'admin-login:email:'.sha1($email);
        $ipKey = 'admin-login:ip:'.sha1((string) $request->ip());

        if (RateLimiter::tooManyAttempts($emailKey, $max) || RateLimiter::tooManyAttempts($ipKey, $max)) {
            $seconds = max(RateLimiter::availableIn($emailKey), RateLimiter::availableIn($ipKey));

            return back()->with('error', __('admin.locked', ['minutes' => (int) ceil($seconds / 60)]));
        }

        $admin = Admin::where('email', $email)->first();
        $valid = $admin !== null && Hash::check((string) $request->input('password'), $admin->password)
            && $admin->isActive(); // disabled answers exactly like a wrong password (C §6.2.3)

        if (! $valid) {
            RateLimiter::hit($emailKey, $lockMinutes * 60);
            RateLimiter::hit($ipKey, $lockMinutes * 60);
            // hashed coarse reason only — no email in the audit trail (C §12)
            $reasonHash = substr(hash('sha256', $admin !== null && ! $admin->isActive() ? 'disabled' : 'invalid'), 0, 12);
            AuditLogger::record(
                'admin.login_failed',
                Actor::guest(),
                Subject::make('admin', $admin !== null ? (int) $admin->id : 0),
                ['reason' => $reasonHash],
                false
            );

            return back()->with('error', __('admin.invalid_credentials'))->withInput(['email' => $email]);
        }

        RateLimiter::clear($emailKey);
        RateLimiter::clear($ipKey);

        $request->session()->put('admin.pending2fa', [
            'admin_id' => (int) $admin->id,
            'flow' => $admin->hasTwoFactor() ? 'challenge' : 'enroll',
            'expires_at' => now()->getTimestamp() + self::PENDING_TTL_SECONDS,
        ]);

        if ($admin->hasTwoFactor()) {
            return redirect()->route('admin.2fa.challenge.form');
        }

        return redirect()->route('admin.2fa.setup.form'); // C-T01: no panel access until 2FA is set
    }

    public function showSetup(Request $request): View|RedirectResponse
    {
        $admin = $this->pendingAdmin($request, 'enroll');
        if ($admin === null) {
            return redirect()->route('admin.login.form');
        }

        // generate the secret once; it stays unconfirmed until a valid code arrives
        if ($admin->two_factor_secret === null) {
            $admin->two_factor_secret = Totp::generateSecret();
            $admin->save();
        }

        return view('admin.two-factor-setup', [
            'secret' => (string) $admin->two_factor_secret,
            'uri' => Totp::uri($admin->email, (string) $admin->two_factor_secret),
        ]);
    }

    public function confirmSetup(Request $request): View|RedirectResponse
    {
        $admin = $this->pendingAdmin($request, 'enroll');
        if ($admin === null) {
            return redirect()->route('admin.login.form');
        }

        if (! Totp::verify((string) $admin->two_factor_secret, (string) $request->input('code'))) {
            AuditLogger::record('admin.2fa_failed', Actor::admin((int) $admin->id), Subject::make('admin', (int) $admin->id), [], false);

            return back()->with('error', __('admin.2fa.invalid_code'));
        }

        $admin->two_factor_confirmed_at = now();
        $codes = RecoveryCodes::generate();
        $admin->two_factor_recovery_codes = $codes['hashes'];
        $admin->save();

        $this->finishLogin($request, $admin);

        AuditLogger::record('admin.2fa_enabled', Actor::admin((int) $admin->id), Subject::make('admin', (int) $admin->id), [], false);

        // the recovery codes are shown exactly ONCE, never stored in plaintext
        return view('admin.recovery-codes', ['codes' => $codes['plain']]);
    }

    public function showChallenge(Request $request): View|RedirectResponse
    {
        if ($this->pendingAdmin($request, 'challenge') === null) {
            return redirect()->route('admin.login.form');
        }

        return view('admin.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $admin = $this->pendingAdmin($request, 'challenge');
        if ($admin === null) {
            return redirect()->route('admin.login.form');
        }

        $lockKey = 'admin-2fa:'.sha1((string) $admin->id);
        $max = (int) Settings::get('admin.login_max_failures');
        $lockMinutes = (int) Settings::get('admin.login_lock_minutes');

        if (RateLimiter::tooManyAttempts($lockKey, $max)) {
            return redirect()->route('admin.login.form')
                ->with('error', __('admin.locked', ['minutes' => (int) ceil(RateLimiter::availableIn($lockKey) / 60)]));
        }

        $recoveryRemaining = RecoveryCodes::consume((string) $request->input('recovery_code'), (array) ($admin->two_factor_recovery_codes ?? []));

        if (! Totp::verify((string) $admin->two_factor_secret, (string) $request->input('code')) && $recoveryRemaining === null) {
            RateLimiter::hit($lockKey, $lockMinutes * 60);
            AuditLogger::record('admin.2fa_failed', Actor::admin((int) $admin->id), Subject::make('admin', (int) $admin->id), [], false);

            return back()->with('error', __('admin.2fa.invalid_code'));
        }

        if ($recoveryRemaining !== null) {
            $admin->two_factor_recovery_codes = $recoveryRemaining;
            $admin->save();
        }

        RateLimiter::clear($lockKey);
        $this->finishLogin($request, $admin);

        return redirect()->route('admin.home');
    }

    public function logout(Request $request): RedirectResponse
    {
        AdminAuth::destroy($request);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login.form')->with('status', __('admin.logged_out'));
    }

    public function showPasswordChange(Request $request): View
    {
        $admin = $request->attributes->get('admin');

        return view('admin.account-password', ['admin' => $admin]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $admin = $request->attributes->get('admin');

        $request->validate(['current_password' => ['required', 'string']]);

        if (! Hash::check((string) $request->input('current_password'), $admin->password)) {
            return back()->with('error', __('admin.password.current_wrong'));
        }

        $violations = PasswordPolicy::violations((string) $request->input('new_password'));
        if ($violations !== []) {
            return back()->with('error', $violations[0]);
        }

        if ($request->input('new_password') !== $request->input('new_password_confirmation')) {
            return back()->with('error', __('admin.password.mismatch'));
        }

        $admin->password = (string) $request->input('new_password');
        $admin->must_change_password = false;
        $admin->save();

        // C §6.3: a password change revokes ALL sessions, including this one
        AdminAuth::destroyAll((int) $admin->id);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        AuditLogger::record(
            'admin.password_changed',
            Actor::admin((int) $admin->id),
            Subject::make('admin', (int) $admin->id),
            [],
            true
        );

        return redirect()->route('admin.login.form')->with('status', __('admin.password.changed'));
    }

    private function pendingAdmin(Request $request, string $flow): ?Admin
    {
        $pending = $request->session()->get('admin.pending2fa');
        if (! is_array($pending) || ($pending['flow'] ?? '') !== $flow
            || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        $admin = Admin::find((int) ($pending['admin_id'] ?? 0));

        return ($admin !== null && $admin->isActive()) ? $admin : null;
    }

    private function finishLogin(Request $request, Admin $admin): void
    {
        $request->session()->regenerate();
        $request->session()->forget('admin.pending2fa');

        // new-device flag: did this admin have ANY previous session? (C §6.2.6)
        $newDevice = DB::table('admin_sessions')->where('admin_id', $admin->id)->exists();

        AdminAuth::start($admin, (string) $request->ip());

        $admin->last_login_at = now();
        $admin->last_login_ip = (string) $request->ip();
        $admin->save();

        AuditLogger::record(
            'admin.login',
            Actor::admin((int) $admin->id),
            Subject::make('admin', (int) $admin->id),
            ['new_device' => $newDevice ? 'true' : 'false'],
            false
        );
    }
}
