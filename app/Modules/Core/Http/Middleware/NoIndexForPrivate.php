<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoIndexForPrivate
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is(...(array) config('security.private_paths', []))) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
