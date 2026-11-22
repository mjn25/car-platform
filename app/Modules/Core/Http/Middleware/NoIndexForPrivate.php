<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A §۹: مسیرهای خصوصی (پنل/ورود/OTP/ادمین) noindex,nofollow می‌گیرند.
 * به‌صورت global اعمال می‌شود؛ فهرست پیشوندها در config('core.private_paths').
 */
final class NoIndexForPrivate
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (self::isPrivatePath($request->path())) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    public static function isPrivatePath(string $path): bool
    {
        $path = trim($path, '/');

        foreach ((array) config('core.private_paths') as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
