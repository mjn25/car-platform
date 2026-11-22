<?php

use App\Modules\Core\Console\PruneAuditCommand;
use App\Modules\Core\Console\ReplayAuditCommand;
use App\Modules\Core\Console\VerifyAuditChainCommand;
use App\Modules\Core\Http\Middleware\ForceHttps;
use App\Modules\Core\Http\Middleware\NoIndexForPrivate;
use App\Modules\Core\Http\Middleware\RequestContextMiddleware;
use App\Modules\Core\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        VerifyAuditChainCommand::class,
        ReplayAuditCommand::class,
        PruneAuditCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        // A §۸/§۹: TrustProxies پیش‌فرض — هیچ هدر forwarded باور نمی‌شود؛
        // اگر روزی پشت پروکسی رفتیم فقط IPهای همان پروکسی trust می‌شود.
        $middleware->append(RequestContextMiddleware::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->append(NoIndexForPrivate::class);
        $middleware->append(ForceHttps::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
