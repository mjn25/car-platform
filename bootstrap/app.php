<?php

use App\Modules\Admin\Console\Commands\CreateOwnerCommand;
use App\Modules\Admin\Http\Middleware\AdminAuthenticate;
use App\Modules\Admin\Http\Middleware\AdminIpAllowlist;
use App\Modules\Admin\Http\Middleware\AdminPermission;
use App\Modules\Admin\Http\Middleware\EnsureAdminEnrolled;
use App\Modules\Admin\Http\Middleware\MustChangePassword;
use App\Modules\Ads\Console\AdExpireCommand;
use App\Modules\Ads\Console\CheckEnvCommand;
use App\Modules\Ads\Console\CleanupDraftsCommand;
use App\Modules\Ads\Console\ModeratePendingCommand;
use App\Modules\Ads\Console\PendingSlaReportCommand;
use App\Modules\Ads\Console\PurgeImagesCommand;
use App\Modules\Ads\Console\SweepOrphansCommand;
use App\Modules\Blog\Console\PublishScheduledCommand;
use App\Modules\Core\Http\Middleware\ForceHttps;
use App\Modules\Core\Http\Middleware\NoIndexForPrivate;
use App\Modules\Core\Http\Middleware\RequestContextMiddleware;
use App\Modules\Core\Http\Middleware\SecurityHeaders;
use App\Modules\Identity\Http\Middleware\EnsureTermsAccepted;
use App\Modules\Identity\Http\Middleware\EnsureUserActive;
use App\Modules\Panels\Http\Middleware\RedirectToOwnPanel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // C §5/§6: admin panel routes (separate guard/session from end users)
            Route::middleware('web')->group(base_path('routes/admin.php'));
        }
    )
    ->withCommands([
        VerifyAuditChainCommand::class,
        ReplayAuditCommand::class,
        PruneAuditCommand::class,
        CreateOwnerCommand::class,
        ModeratePendingCommand::class,
        PublishScheduledCommand::class,
        AdExpireCommand::class,
        CheckEnvCommand::class,
        CleanupDraftsCommand::class,
        PurgeImagesCommand::class,
        SweepOrphansCommand::class,
        PendingSlaReportCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend([
            ForceHttps::class,
            RequestContextMiddleware::class,
        ]);
        $middleware->append([
            SecurityHeaders::class,
            NoIndexForPrivate::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'e', // N §12: the counting beacon — same-origin + throttle + shape checks guard it
        ]);
        $middleware->alias([
            'terms.accepted' => EnsureTermsAccepted::class,
            'user.active' => EnsureUserActive::class,
            'admin.ip_allowlist' => AdminIpAllowlist::class,
            'admin.auth' => AdminAuthenticate::class,
            'admin.enrolled' => EnsureAdminEnrolled::class,
            'admin.must_change' => MustChangePassword::class,
            'admin.permission' => AdminPermission::class,
            'panel.scope' => RedirectToOwnPanel::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
