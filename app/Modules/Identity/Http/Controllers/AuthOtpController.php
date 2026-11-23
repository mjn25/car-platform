<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Phone;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\OtpException;
use App\Modules\Identity\Support\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * B §5/§6.B1: HTTP flow of OTP request and verification.
 *
 * - The phone travels only in the server-side session, never in a hidden
 *   input or the URL (B §5).
 * - Responses and timing are identical for existing and unknown numbers
 *   until the code is verified (anti-enumeration, B §6.B1).
 * - Session keys (B §5): otp.phone (10 min), reg.phone_verified (10 min;
 *   consumed by the registration story).
 */
final class AuthOtpController extends Controller
{
    private const SESSION_PHONE = 'otp.phone';

    private const SESSION_REG = 'reg.phone_verified';

    /** B §5: both intermediate session keys live 10 minutes. */
    private const SESSION_TTL_MINUTES = 10;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $phoneInput = (string) $request->input('phone');

        try {
            OtpService::send($phoneInput, (string) $request->ip());
        } catch (OtpException $e) {
            return redirect()->route('login')->with('error', $this->message($e));
        }

        $phone = (string) Phone::normalize($phoneInput);
        $request->session()->put(self::SESSION_PHONE, [
            'phone' => $phone,
            'expires_at' => now()->addMinutes(self::SESSION_TTL_MINUTES)->getTimestamp(),
        ]);

        return redirect()->route('auth.otp.verify.form');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $phone = $this->sessionPhone($request);

        if ($phone === null) {
            return redirect()
                ->route('login')
                ->with('error', __('identity.flow.resend_needed'));
        }

        return view('auth.otp-verify', ['maskedPhone' => Phone::mask($phone)]);
    }

    public function verifyOtp(Request $request): RedirectResponse|View
    {
        $phone = $this->sessionPhone($request);

        if ($phone === null) {
            return redirect()->route('login')->with('error', __('identity.flow.resend_needed'));
        }

        try {
            OtpService::verify($phone, (string) $request->input('code'), (string) $request->ip());
        } catch (OtpException $e) {
            return back()->with('error', $this->message($e));
        }

        $request->session()->forget(self::SESSION_PHONE);

        return $this->routeByUserState($request, $phone);
    }

    /** B §6.B1 step 9: branch by user state after a verified phone. */
    private function routeByUserState(Request $request, string $phone): RedirectResponse|View
    {
        $user = User::withTrashed()->where('phone', $phone)->first();

        // unknown number → registration flow (register form is the next story;
        // the verified phone waits in the session meanwhile)
        if ($user === null) {
            $request->session()->put(self::SESSION_REG, [
                'phone' => $phone,
                'verified_at' => now()->getTimestamp(),
            ]);

            return redirect()
                ->route('login')
                ->with('status', __('identity.flow.phone_verified'));
        }

        if ($user->deleted_at !== null) {
            return redirect()
                ->route('login')
                ->with('error', __('identity.flow.deleted_support'));
        }

        if ($user->status !== User::STATUS_ACTIVE) {
            return view('auth.status', [
                'status' => $user->status,
                'reason' => $user->status_reason,
            ]);
        }

        return $this->login($request, $user);
    }

    /** B §6.B5: regenerate session, login, last_login update, audit log. */
    private function login(Request $request, User $user): RedirectResponse
    {
        $request->session()->regenerate();
        auth()->login($user, remember: false);

        $user->forceFill([
            'last_login_at' => Carbon::now('UTC'),
            'last_login_ip' => (string) $request->ip(),
        ])->save();

        AuditLogger::record(
            'user.login',
            Actor::user((int) $user->id),
            Subject::make('user', (int) $user->id),
            [],
            false
        );

        // panel route arrives with module C; the welcome page is the interim target
        return redirect('/')->with('status', __('identity.flow.welcome_back'));
    }

    private function message(OtpException $e): string
    {
        return __('identity.otp_errors.'.$e->reason, [
            'seconds' => $e->secondsLeft,
            'minutes' => $e->minutesLeft,
            'attempts_left' => $e->attemptsLeft,
        ]);
    }

    private function sessionPhone(Request $request): ?string
    {
        $payload = $request->session()->get(self::SESSION_PHONE);

        if (! is_array($payload) || ! isset($payload['phone'], $payload['expires_at'])) {
            return null;
        }

        if ((int) $payload['expires_at'] < now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_PHONE);

            return null;
        }

        return (string) $payload['phone'];
    }
}
