<?php

namespace App\Modules\Panels\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * J §2 — the two panels are separate surfaces. A personal user who opens
 * /showroom/* is SOFTLY redirected to /panel (and the reverse for a
 * business user) — never a bare 403. The shared routes of module E (the
 * write path and the ad detail) are exempt: only the panel PAGE routes
 * redirect. The rule is evaluated per request, so a type change made by
 * the admin lands the very next request in the right panel (J-T02) with
 * the session untouched.
 */
final class RedirectToOwnPanel
{
    private const PANEL_PAGES = ['panel' => 'showroom', 'panel/ads' => 'showroom/ads', 'panel/messages' => 'showroom/messages', 'panel/orders' => 'showroom/orders'];

    /** J §2/M §8: personal equivalents of the showroom-only pages [ASSUMPTION: plans → orders]. */
    private const PERSONAL_PAGES = ['showroom/plans' => 'panel/orders'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null) {
            $path = trim((string) $request->path(), '/');
            $isBusiness = (string) $user->type !== 'personal';

            if ($isBusiness && isset(self::PANEL_PAGES[$path])) {
                return redirect()->to($this->withQuery(self::PANEL_PAGES[$path], $request));
            }
            if (! $isBusiness && ($path === 'showroom' || str_starts_with($path, 'showroom/'))) {
                $target = self::PERSONAL_PAGES[$path] ?? 'panel'.substr($path, 8); // strip 'showroom'

                return redirect()->to($this->withQuery($target, $request));
            }
        }

        return $next($request);
    }

    private function withQuery(string $target, Request $request): string
    {
        $query = http_build_query($request->query());

        return $query === '' ? '/'.$target : '/'.$target.'?'.$query;
    }
}
