<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Support\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequestContextMiddleware
{
    public function __construct(private RequestContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Client-supplied values are deliberately ignored.
        $this->context->setRequestId(RequestContext::generateId());

        $response = $next($request);
        $response->headers->set('X-Request-Id', $this->context->requestId());

        return $response;
    }
}
