<?php

use App\Modules\Ads\Http\Controllers\PanelAdController;
use App\Modules\Ads\Http\Controllers\WizardController;
use App\Modules\Core\Http\Controllers\TermsPageController;
use App\Modules\Identity\Http\Controllers\AcceptTermsController;
use App\Modules\Identity\Http\Controllers\AuthOtpController;
use App\Modules\Identity\Http\Controllers\LogoutController;
use App\Modules\Identity\Http\Controllers\ProfileController;
use App\Modules\Identity\Http\Controllers\RegisterController;
use App\Modules\Identity\Http\Controllers\SessionController;
use App\Modules\PublicSite\Http\Controllers\PublicAdController;
use App\Modules\PublicSite\Http\Controllers\PublicBlogController;
use App\Modules\PublicSite\Http\Controllers\PublicHomeController;
use App\Modules\Stats\Http\Controllers\AdStatsController;
use App\Modules\Stats\Http\Controllers\BeaconController;
use App\Modules\Stats\Http\Controllers\PhoneRevealController;
use Illuminate\Support\Facades\Route;

// N §12 — the counting beacon: no session usage, CSRF-exempt (same-origin +
// shape + throttle guards), a silent 204, noindex/no-store
Route::post('/e', BeaconController::class)->middleware('throttle:stats-beacon')->name('stats.beacon');

// N §12 — the phone reveal: CSRF-protected, hard-throttled, the ceilings
// and the scrape block live in the controller
Route::post('/ads/{ad}/phone', PhoneRevealController::class)
    ->middleware('throttle:phone-reveal')->name('ads.phone');

// public landing (DS-03 home); held users are diverted by terms.accepted
Route::get('/', [PublicHomeController::class, 'index'])
    ->middleware('terms.accepted')->name('welcome');

// target of Laravel's RedirectIfAuthenticated defaults; panel comes with module C
Route::redirect('/home', '/')->name('home');

// G — the public surface: only ACTIVE ads exist here (E §13.2; 410 for
// sold/deleted, a temporary 404 for the other non-active states, E-T59)
Route::get('/ads', [PublicAdController::class, 'index'])->name('ads.index');
Route::get('/ads/{publicId}', [PublicAdController::class, 'show'])->name('ads.show');
Route::get('/sitemap.xml', [PublicAdController::class, 'sitemap']);
Route::get('/robots.txt', [PublicAdController::class, 'robots']);

// P — the public blog (US-C-27 / G): only PUBLISHED posts, a soft-deleted
// one answers a PERMANENT 410, every other state a temporary 404 (the
// E-T59 rule of the ads surface applies the same way)
Route::get('/blog', [PublicBlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('blog.show');

// B §6.B1 (B-T27): re-acceptance of a new terms version
// (doc route table B §5: GET/POST /terms/accept)
// Registered BEFORE /terms/{version} so the literal segment wins.
Route::middleware('auth')->group(function (): void {
    Route::get('/terms/accept', [AcceptTermsController::class, 'show'])
        ->name('terms.accept.form');
    Route::post('/terms/accept', [AcceptTermsController::class, 'accept'])
        ->name('terms.accept')->middleware('throttle:10,1');

    // B §5: logout is reachable even while the user is held on the form
    Route::post('/logout', [LogoutController::class, 'destroy'])
        ->name('logout');

    // B §6.B6 (US-B-06): own profile — inactive accounts are logged out first
    Route::get('/account/profile', [ProfileController::class, 'show'])
        ->name('account.profile.form')->middleware(['terms.accepted', 'user.active']);
    Route::put('/account/profile', [ProfileController::class, 'update'])
        ->name('account.profile.update')->middleware(['terms.accepted', 'user.active', 'throttle:20,1']);

    // B §6.B5.7 (US-B-09): revoke every other session of this user
    Route::post('/account/sessions/logout-others', [SessionController::class, 'logoutOthers'])
        ->name('account.sessions.logout_others')->middleware(['terms.accepted', 'throttle:10,1']);
});

// A §6/B-T27: public pages of the current terms/privacy version
Route::get('/terms', [TermsPageController::class, 'showTerms'])->name('terms.current');
Route::get('/terms/{version}', [TermsPageController::class, 'showTermsVersion'])->name('terms.version');
Route::get('/privacy', [TermsPageController::class, 'showPrivacy'])->name('privacy.current');
Route::get('/privacy/{version}', [TermsPageController::class, 'showPrivacyVersion'])->name('privacy.version');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthOtpController::class, 'showLogin'])->name('login');

    // B §5: OTP request and verification
    Route::post('/auth/otp/send', [AuthOtpController::class, 'sendOtp'])
        ->name('auth.otp.send')->middleware('throttle:otp-send');
    Route::get('/auth/otp/verify', [AuthOtpController::class, 'showVerify'])
        ->name('auth.otp.verify.form');
    Route::post('/auth/otp/verify', [AuthOtpController::class, 'verifyOtp'])
        ->name('auth.otp.verify')->middleware('throttle:otp-verify');

    // B §5: registration completes only with the reg.phone_verified session
    Route::get('/register/complete', [RegisterController::class, 'showComplete'])
        ->name('register.complete.form');
    Route::post('/register/complete', [RegisterController::class, 'complete'])
        ->name('register.complete')->middleware('throttle:10,1');
});

// E §13.1 (slice S4): the ad panel — ownership-only binding, foreign ads 404
Route::middleware(['auth', 'terms.accepted', 'user.active'])->prefix('panel')->name('panel.')->group(function (): void {
    // creating a draft happens on GET create AND on POST /ads (E §6.1)
    Route::get('/ads/create', [PanelAdController::class, 'store'])->name('ads.create');
    Route::post('/ads', [PanelAdController::class, 'store'])->name('ads.store');

    // DS-05 §21: the stepped wizard over the same draft machinery — the
    // classic single form above stays untouched (E tests keep their route)
    Route::get('/ads/new', [WizardController::class, 'start'])->name('ads.wizard.start');
    Route::get('/ads/new/done', [WizardController::class, 'done'])->name('ads.wizard.done');
    Route::get('/ads/new/{ad}/{step}', [WizardController::class, 'step'])
        ->whereNumber(['ad', 'step'])->name('ads.wizard.step');
    Route::post('/ads/new/{ad}/{step}/save', [WizardController::class, 'save'])
        ->whereNumber(['ad', 'step'])->name('ads.wizard.save');
    Route::post('/ads/new/{ad}/publish', [WizardController::class, 'publish'])
        ->whereNumber('ad')->name('ads.wizard.publish');

    Route::get('/ads/{ad}/edit', [PanelAdController::class, 'edit'])->name('ads.edit');
    Route::put('/ads/{ad}', [PanelAdController::class, 'update'])->name('ads.update');
    Route::get('/ads/{ad}', [PanelAdController::class, 'preview'])->name('ads.preview');
    Route::get('/ads/{ad}/stats', [AdStatsController::class, 'forAd'])->name('ads.stats');

    // E §9/§13.1 (slice S5): the pictures of the ad. The upload is throttled
    // per owner (30 an hour, SEC-T45); the other two change what is there.
    Route::post('/ads/{ad}/images', [PanelAdController::class, 'uploadImages'])
        ->name('ads.images.store')->middleware('throttle:ads-upload');
    Route::delete('/ads/{ad}/images/{image}', [PanelAdController::class, 'destroyImage'])->name('ads.images.destroy');
    Route::patch('/ads/{ad}/images/order', [PanelAdController::class, 'reorderImages'])->name('ads.images.order');

    Route::post('/ads/{ad}/submit', [PanelAdController::class, 'submit'])->name('ads.submit')->middleware('throttle:10,1');

    // E §8.2/§8.3 (slice S7): renew the EXPIRED ad (T7) and bump the ACTIVE
    // one — free quota until monetization
    Route::post('/ads/{ad}/renew', [PanelAdController::class, 'renew'])->name('ads.renew');
    Route::post('/ads/{ad}/bump', [PanelAdController::class, 'bump'])->name('ads.bump');

    // E §8.4 (slice S6): the owner takes the ad off the market — sold (T8)
    // and the soft delete (T9); the purge stays with module L
    Route::post('/ads/{ad}/mark-sold', [PanelAdController::class, 'markSold'])->name('ads.mark_sold');
    Route::delete('/ads/{ad}', [PanelAdController::class, 'destroy'])->name('ads.destroy');

    // E §13.1 (P1, built with J): «ثبت آگهی مشابه» from an INACTIVE ad
    Route::post('/ads/{ad}/duplicate', [PanelAdController::class, 'duplicate'])->name('ads.duplicate');
});

// J §5 — the user panels. The PAGE routes carry panel.scope (J §2: each
// type is softly redirected to its own panel; the E write routes above
// are shared and exempt). The inbox serves both panels.
use App\Modules\Packages\Http\Controllers\AdUpgradeController;
use App\Modules\Packages\Http\Controllers\PaymentCallbackController;
use App\Modules\Panels\Http\Controllers\PanelAdsListController;
use App\Modules\Panels\Http\Controllers\PanelHomeController;
use App\Modules\Panels\Http\Controllers\PanelMessagesController;
use App\Modules\Panels\Http\Controllers\PanelOrdersController;
use App\Modules\Panels\Http\Controllers\ShowroomAdsController;
use App\Modules\Panels\Http\Controllers\ShowroomController;

Route::middleware(['auth', 'terms.accepted', 'user.active', 'panel.scope'])
    ->prefix('panel')->name('panel.')->group(function (): void {
        Route::get('/', [PanelHomeController::class, 'index'])->name('home');
        Route::get('/ads', [PanelAdsListController::class, 'index'])->name('ads.index');
        Route::get('/messages', [PanelMessagesController::class, 'index'])->name('messages');
        Route::get('/orders', [PanelOrdersController::class, 'index'])->name('orders');
        // M §8 — the ad-pack purchase path (both panel types may upgrade a given ad)
        Route::get('/ads/{ad}/upgrade', [AdUpgradeController::class, 'show'])->name('ads.upgrade');
        Route::post('/ads/{ad}/upgrade', [AdUpgradeController::class, 'store'])->name('ads.upgrade.store')->middleware('throttle:20,1');
    });

// M §8 — the gateway return: no auth, no CSRF, hard-throttled; the ONLY
// accepted proof is the server-side verify inside the controller.
Route::get('/pay/callback/{gateway}', PaymentCallbackController::class)
    ->name('pay.callback')->middleware('throttle:30,1');

Route::middleware(['auth', 'terms.accepted', 'user.active', 'panel.scope'])
    ->prefix('showroom')->name('showroom.')->group(function (): void {
        Route::get('/', [ShowroomController::class, 'index'])->name('home');
        Route::get('/ads', [ShowroomAdsController::class, 'index'])->name('ads.index');
        Route::get('/ads/create', [ShowroomController::class, 'create'])->name('ads.create');
        Route::post('/ads/bulk/{action}', [ShowroomAdsController::class, 'bulk'])
            ->whereIn('action', ['bump', 'renew', 'mark-sold', 'delete'])->name('ads.bulk');
        Route::get('/stats', [AdStatsController::class, 'showroom'])->name('stats');
        Route::post('/plans/{plan}/subscribe', [ShowroomController::class, 'subscribe'])->name('plans.subscribe')->middleware('throttle:20,1');
        Route::get('/ads/{ad}/stats', [AdStatsController::class, 'forAd'])->name('ads.stats');
        Route::get('/stats/export', [AdStatsController::class, 'csv'])->name('stats.export');
        Route::get('/plans', [ShowroomController::class, 'plans'])->name('plans');
        Route::get('/orders', [ShowroomController::class, 'orders'])->name('orders');
        Route::get('/profile', [ShowroomController::class, 'profile'])->name('profile');
        Route::get('/messages', [PanelMessagesController::class, 'index'])->name('messages');
    });
