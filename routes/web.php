<?php

use App\Modules\Identity\Http\Controllers\AuthOtpController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// target of Laravel's RedirectIfAuthenticated defaults; panel comes with module C
Route::redirect('/home', '/')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthOtpController::class, 'showLogin'])->name('login');

    // B §5: OTP request and verification
    Route::post('/auth/otp/send', [AuthOtpController::class, 'sendOtp'])
        ->name('auth.otp.send')->middleware('throttle:otp-send');
    Route::get('/auth/otp/verify', [AuthOtpController::class, 'showVerify'])
        ->name('auth.otp.verify.form');
    Route::post('/auth/otp/verify', [AuthOtpController::class, 'verifyOtp'])
        ->name('auth.otp.verify')->middleware('throttle:otp-verify');
});
