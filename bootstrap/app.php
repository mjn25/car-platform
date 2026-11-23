<?php

use App\Modules\Core\Http\Middleware\ForceHttps;
use App\Modules\Core\Http\Middleware\NoIndexForPrivate;
use App\Modules\Core\Http\Middleware\RequestContextMiddleware;
use App\Modules\Core\Http\Middleware\SecurityHeaders;
use App\Modules\Identity\Http\Middleware\EnsureTermsAccepted;
use App\Modules\Identity\Http\Middleware\EnsureUserActive;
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
        $middleware->prepend([
            ForceHttps::class,
            RequestContextMiddleware::class,
        ]);
        $middleware->append([
            SecurityHeaders::class,
            NoIndexForPrivate::class,
        ]);
        $middleware->alias([
            'terms.accepted' => EnsureTermsAccepted::class,
            'user.active' => EnsureUserActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
