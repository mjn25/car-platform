<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A §۹: هدرهای امنیتی عمومی.
 * HSTS فقط production با HTTPS؛ CSP ابتدا Report-Only (A §۱۳ ابهام ۳).
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ((array) config('core.security_headers') as $header => $value) {
            $response->headers->set($header, $value);
        }

        // Content-Security-Policy پایه — ابتدا فقط گزارش
        if ($csp = (string) config('core.csp_report_only')) {
            $response->headers->set('Content-Security-Policy-Report-Only', $csp);
        }

        // Strict-Transport-Security فقط production
        if (app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}
