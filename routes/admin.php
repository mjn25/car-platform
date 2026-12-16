<?php

use App\Modules\Admin\Http\Controllers\AdminAccountController;
use App\Modules\Admin\Http\Controllers\AdminAdController;
use App\Modules\Admin\Http\Controllers\AdminAdReviewController;
use App\Modules\Admin\Http\Controllers\AdminAuditController;
use App\Modules\Admin\Http\Controllers\AdminAuthController;
use App\Modules\Admin\Http\Controllers\AdminBlogCategoryController;
use App\Modules\Admin\Http\Controllers\AdminBlogPostController;
use App\Modules\Admin\Http\Controllers\AdminHomeController;
use App\Modules\Admin\Http\Controllers\AdminManagementController;
use App\Modules\Admin\Http\Controllers\AdminOrdersController;
use App\Modules\Admin\Http\Controllers\AdminSettingsController;
use App\Modules\Admin\Http\Controllers\AdminUserController;
use Illuminate\Support\Facades\Route;

// C §5/§6: admin dashboard routes. Everything under /admin is noindex/no-store
// (config('security.private_paths')). The pending-2FA routes accept the
// password-pending state; every CONTENT route carries admin.permission.
Route::prefix('admin')->middleware(['admin.ip_allowlist'])->group(function (): void {
    // C1: login — pre-auth routes (C-T31 exceptions are only these + home/logout/password-change)
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login.form');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login')->middleware('throttle:20,1');

    Route::get('/two-factor/setup', [AdminAuthController::class, 'showSetup'])->name('admin.2fa.setup.form');
    Route::post('/two-factor/setup', [AdminAuthController::class, 'confirmSetup'])->name('admin.2fa.setup')->middleware('throttle:20,1');
    Route::get('/two-factor/challenge', [AdminAuthController::class, 'showChallenge'])->name('admin.2fa.challenge.form');
    Route::post('/two-factor/challenge', [AdminAuthController::class, 'verifyChallenge'])->name('admin.2fa.challenge')->middleware('throttle:20,1');

    // leaving must always work (same exemption as the end-user logout)
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

    // full panel access: separate admin session + confirmed 2FA
    Route::middleware(['admin.auth', 'admin.enrolled', 'admin.must_change'])->group(function (): void {
        Route::get('/', [AdminHomeController::class, 'index'])->name('admin.home');

        // C §6.2.6/§10.16 (C-T07): forced password change before anything else
        Route::get('/account/password', [AdminAuthController::class, 'showPasswordChange'])->name('admin.password.form');
        Route::post('/account/password', [AdminAuthController::class, 'updatePassword'])->name('admin.password.update')->middleware('throttle:20,1');

        // C §10.16 (C15): my account — own-account routes carry no admin.permission
        Route::get('/account', [AdminAccountController::class, 'index'])->name('admin.account');
        Route::post('/account/recovery-codes', [AdminAccountController::class, 'regenerateRecoveryCodes'])->name('admin.account.recovery-codes')->middleware('throttle:20,1');
        Route::post('/account/sessions/logout-others', [AdminAccountController::class, 'logoutOthers'])->name('admin.account.logout-others');

        // C §10.15 (C14): admin management — owner only (admins.manage ★)
        Route::middleware('admin.permission:admins.manage')->group(function (): void {
            Route::get('/admins', [AdminManagementController::class, 'index'])->name('admin.admins');
            Route::get('/admins/create', [AdminManagementController::class, 'create'])->name('admin.admins.create');
            Route::post('/admins', [AdminManagementController::class, 'store'])->name('admin.admins.store')->middleware('throttle:20,1');
            Route::post('/admins/{admin}/role', [AdminManagementController::class, 'changeRole'])->name('admin.admins.role');
            Route::post('/admins/{admin}/disable', [AdminManagementController::class, 'disable'])->name('admin.admins.disable');
            Route::post('/admins/{admin}/enable', [AdminManagementController::class, 'enable'])->name('admin.admins.enable');
            Route::post('/admins/{admin}/2fa-reset', [AdminManagementController::class, 'resetTwoFactor'])->name('admin.admins.2fa-reset');
            Route::post('/admins/{admin}/logout-sessions', [AdminManagementController::class, 'logoutSessions'])->name('admin.admins.logout-sessions');
        });

        // C §10.14 (C11): audit log viewer — owner only (audit.view); read-only
        Route::get('/audit', [AdminAuditController::class, 'index'])->name('admin.audit')->middleware('admin.permission:audit.view');

        // C §10.12 (C9): site settings — view with settings.view, save with settings.edit (★)
        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('admin.settings')->middleware('admin.permission:settings.view');
        Route::get('/settings/history', [AdminSettingsController::class, 'history'])->name('admin.settings.history')->middleware('admin.permission:settings.view');
        Route::post('/settings', [AdminSettingsController::class, 'save'])->name('admin.settings.save')->middleware(['admin.permission:settings.edit', 'throttle:20,1']);

        // C §10.3 (C5): users — list/file with users.view; section gates separately
        // US-ADM-02: manual account creation with users.create
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('admin.users.create')->middleware('admin.permission:users.create');
        Route::post('/users/create', [AdminUserController::class, 'store'])->name('admin.users.store')->middleware(['admin.permission:users.create', 'throttle:20,1']);
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users')->middleware('admin.permission:users.view');
        Route::get('/users/{publicId}', [AdminUserController::class, 'file'])->name('admin.users.file')->middleware('admin.permission:users.view');
        Route::get('/users/{publicId}/timeline', [AdminUserController::class, 'timeline'])->name('admin.users.timeline')->middleware('admin.permission:users.view_timeline');
        Route::post('/users/{publicId}/phone-reveal', [AdminUserController::class, 'phoneReveal'])->name('admin.users.phone-reveal')->middleware('admin.permission:users.view_phone');
        Route::post('/users/{publicId}/notes', [AdminUserController::class, 'addNote'])->name('admin.users.notes')->middleware('admin.permission:notes.write');

        // C §10.3/B7: status + type changes (writes go through UserAdminService)
        Route::post('/users/{publicId}/suspend', [AdminUserController::class, 'suspend'])->name('admin.users.suspend')->middleware('admin.permission:users.suspend');
        Route::post('/users/{publicId}/unsuspend', [AdminUserController::class, 'unsuspend'])->name('admin.users.unsuspend')->middleware('admin.permission:users.suspend');
        Route::post('/users/{publicId}/ban', [AdminUserController::class, 'ban'])->name('admin.users.ban')->middleware('admin.permission:users.ban');
        Route::post('/users/{publicId}/type', [AdminUserController::class, 'changeType'])->name('admin.users.type')->middleware('admin.permission:users.change_type');

        // C §10.1 (C1) + §10.2 (C2): the ad review queue and the ad list —
        // /ads/review BEFORE /ads/{ad}; writes go ONLY through AdAdminService
        Route::get('/ads/review', [AdminAdReviewController::class, 'index'])->name('admin.ads.review')->middleware('admin.permission:ads.review');
        Route::get('/ads/review/{ad}', [AdminAdReviewController::class, 'show'])->name('admin.ads.review.show')->middleware('admin.permission:ads.review');
        Route::post('/ads/review/{ad}/approve', [AdminAdReviewController::class, 'approve'])->name('admin.ads.review.approve')->middleware('admin.permission:ads.review');
        Route::post('/ads/review/{ad}/reject', [AdminAdReviewController::class, 'reject'])->name('admin.ads.review.reject')->middleware('admin.permission:ads.review');
        Route::post('/ads/review/{ad}/release', [AdminAdReviewController::class, 'release'])->name('admin.ads.review.release')->middleware('admin.permission:ads.review');

        // US-ADM-01: an admin opens an ad ON BEHALF of a user (ads.create_for_user)
        Route::get('/ads/create', [AdminAdController::class, 'create'])->name('admin.ads.create')->middleware('admin.permission:ads.create_for_user');
        Route::post('/ads/create', [AdminAdController::class, 'store'])->name('admin.ads.store')->middleware(['admin.permission:ads.create_for_user', 'throttle:20,1']);
        Route::get('/ads', [AdminAdController::class, 'index'])->name('admin.ads')->middleware('admin.permission:ads.view');
        Route::get('/ads/{ad}', [AdminAdController::class, 'show'])->name('admin.ads.show')->middleware('admin.permission:ads.view');
        Route::get('/ads/{ad}/edit', [AdminAdController::class, 'edit'])->name('admin.ads.edit')->middleware('admin.permission:ads.edit');
        Route::put('/ads/{ad}', [AdminAdController::class, 'update'])->name('admin.ads.update')->middleware('admin.permission:ads.edit');
        Route::post('/ads/{ad}/suspend', [AdminAdController::class, 'suspend'])->name('admin.ads.suspend')->middleware('admin.permission:ads.suspend');
        Route::post('/ads/{ad}/unsuspend', [AdminAdController::class, 'unsuspend'])->name('admin.ads.unsuspend')->middleware('admin.permission:ads.suspend');

        // P section 10.6 (US-C-27): the blog management — list with blog.view,
        // writes with blog.write, publish/archive with blog.publish,
        // delete/restore with blog.delete (the blogger role holds only view/write)
        Route::get('/blog', [AdminBlogPostController::class, 'index'])->name('admin.blog')->middleware('admin.permission:blog.view');
        Route::get('/blog/create', [AdminBlogPostController::class, 'create'])->name('admin.blog.create')->middleware('admin.permission:blog.write');
        Route::post('/blog', [AdminBlogPostController::class, 'store'])->name('admin.blog.store')->middleware(['admin.permission:blog.write', 'throttle:20,1']);
        Route::get('/blog/categories', [AdminBlogCategoryController::class, 'index'])->name('admin.blog.categories')->middleware('admin.permission:blog.view');
        Route::post('/blog/categories', [AdminBlogCategoryController::class, 'store'])->name('admin.blog.categories.store')->middleware('admin.permission:blog.write');
        Route::post('/blog/categories/{category}/toggle', [AdminBlogCategoryController::class, 'toggle'])->name('admin.blog.categories.toggle')->middleware('admin.permission:blog.write');
        // /blog/{post} resolves inside the controller through the Blog module —
        // no route-model binding here (module C never imports other models)
        Route::get('/blog/{post}/edit', [AdminBlogPostController::class, 'edit'])->name('admin.blog.edit')->middleware('admin.permission:blog.view');
        Route::get('/blog/{post}/preview', [AdminBlogPostController::class, 'preview'])->name('admin.blog.preview')->middleware('admin.permission:blog.view');
        Route::put('/blog/{post}', [AdminBlogPostController::class, 'update'])->name('admin.blog.update')->middleware(['admin.permission:blog.write', 'throttle:20,1']);
        Route::post('/blog/{post}/publish', [AdminBlogPostController::class, 'publish'])->name('admin.blog.publish')->middleware('admin.permission:blog.publish');
        Route::post('/blog/{post}/archive', [AdminBlogPostController::class, 'archive'])->name('admin.blog.archive')->middleware('admin.permission:blog.publish');
        Route::post('/blog/{post}/restore', [AdminBlogPostController::class, 'restore'])->name('admin.blog.restore')->middleware('admin.permission:blog.delete');
        Route::delete('/blog/{post}', [AdminBlogPostController::class, 'destroy'])->name('admin.blog.destroy')->middleware('admin.permission:blog.delete');

        // M §7.4 — orders, manual refund (owner + Re-auth + reason) and the
        // entitlement grant/revoke with a required reason
        Route::get('/orders', [AdminOrdersController::class, 'index'])->name('admin.orders')->middleware('admin.permission:orders.view');
        Route::post('/orders/{order}/refund', [AdminOrdersController::class, 'refund'])->name('admin.orders.refund')->middleware('admin.permission:orders.refund');
        Route::post('/ads/{ad}/entitlements', [AdminOrdersController::class, 'grant'])->name('admin.ads.entitlements.grant')->middleware('admin.permission:entitlements.grant');
        Route::post('/entitlements/{entitlement}/revoke', [AdminOrdersController::class, 'revoke'])->name('admin.entitlements.revoke')->middleware('admin.permission:entitlements.grant');
    });
});
