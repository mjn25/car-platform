<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Support\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * A §۸: تولید request_id (ULID) در middleware اول؛ هم در لاگ و هم در هدر پاسخ X-Request-Id.
 */
final class RequestContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = App::make(RequestContext::class);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $context->requestId());

        return $response;
    }
}
