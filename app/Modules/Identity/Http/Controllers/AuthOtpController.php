<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\Phone;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\AuthFlow;
use App\Modules\Identity\Support\LoginUser;
use App\Modules\Identity\Support\OtpException;
use App\Modules\Identity\Support\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * B §5/§6.B1: HTTP flow of OTP request and verification.
 *
 * - The phone travels only in the server-side session, never in a hidden
 *   input or the URL (B §5).
 * - Responses and timing are identical for existing and unknown numbers
 *   until the code is verified (anti-enumeration, B §6.B1).
 * - Session keys and their 10-minute lifetimes live in AuthFlow (B §5).
 */
final class AuthOtpController extends Controller
{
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

        AuthFlow::putOtpPhone($request->session(), (string) Phone::normalize($phoneInput));

        return redirect()->route('auth.otp.verify.form');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $phone = AuthFlow::otpPhone($request->session());

        if ($phone === null) {
            return redirect()
                ->route('login')
                ->with('error', __('identity.flow.resend_needed'));
        }

        return view('auth.otp-verify', ['maskedPhone' => Phone::mask($phone)]);
    }

    public function verifyOtp(Request $request): RedirectResponse|View
    {
        $phone = AuthFlow::otpPhone($request->session());

        if ($phone === null) {
            return redirect()->route('login')->with('error', __('identity.flow.resend_needed'));
        }

        try {
            OtpService::verify($phone, (string) $request->input('code'), (string) $request->ip());
        } catch (OtpException $e) {
            return back()->with('error', $this->message($e));
        }

        AuthFlow::forgetOtpPhone($request->session());

        return $this->routeByUserState($request, $phone);
    }

    /** B §6.B1 step 9: branch by user state after a verified phone. */
    private function routeByUserState(Request $request, string $phone): RedirectResponse|View
    {
        $user = User::withTrashed()->where('phone', $phone)->first();

        // unknown number → registration flow; the verified phone waits in
        // the session until the register form consumes it. The user lands
        // DIRECTLY on the registration form (BUG-02: sending them back to
        // /login left them in a loop — the phone form again with a verified
        // banner and no link to /register/complete, so a new number could
        // never finish signing up).
        if ($user === null) {
            AuthFlow::putVerifiedPhone($request->session(), $phone);

            return redirect()
                ->route('register.complete.form')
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

        LoginUser::at($request, $user);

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
}
