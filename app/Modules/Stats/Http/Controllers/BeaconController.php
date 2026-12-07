<?php

namespace App\Modules\Stats\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Stats\Support\AdStatsRecorder;
use App\Modules\Stats\Support\VisitorHash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * N §5.2 — POST /e: the thin counting beacon. Everything invalid or
 * unwanted gets a silent 204; nothing here ever logs an audit event
 * (N-T22) and a DB failure must not reach the visitor (N §5.2.12).
 */
final class BeaconController extends Controller
{
    public function __invoke(Request $request, AdStatsRecorder $recorder): Response
    {
        try {
            // 1. shape: t ∈ {imp, view}, ids = unique ints, max 30
            $t = (string) $request->input('t');
            $ids = $request->input('ids');
            if (! in_array($t, ['imp', 'view'], true) || ! is_array($ids) || count($ids) < 1 || count($ids) > 30) {
                return $this->silent();
            }
            $ids = array_values(array_unique(array_map('intval', $ids)));
            foreach ($ids as $id) {
                if ($id <= 0) {
                    return $this->silent();
                }
            }

            // 2. same-origin only (N §5.2.2)
            if (! $this->sameOrigin($request)) {
                return $this->silent();
            }

            // 3. the emergency off-switch
            if (! (bool) Settings::get('stats.enabled')) {
                return $this->silent();
            }

            // 4. bots: an empty UA or a listed pattern (N §5.2.4)
            if ($this->looksLikeBot($request)) {
                return $this->silent();
            }

            // 5. rate ceiling per visitor+IP (N §5.2.5)
            $hash = VisitorHash::from($request);
            $max = max(30, (int) Settings::get('stats.beacon.max_per_hour'));
            if (RateLimiter::tooManyAttempts('stats-beacon:'.$hash.'|'.$request->ip(), $max)) {
                return $this->silent();
            }
            RateLimiter::hit('stats-beacon:'.$hash.'|'.$request->ip());

            // 6-7. only ACTIVE ads, without the viewer's own rows (N-T05)
            $active = DB::table('ads')->whereIn('id', $ids)->where('status', 'active')
                ->whereNull('deleted_at')->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $user = $request->user();
            if ($user !== null) {
                $own = DB::table('ads')->whereIn('id', $active)->where('user_id', (int) $user->id)
                    ->pluck('id')->map(static fn ($id): int => (int) $id)->all();
                $active = array_values(array_diff($active, $own));
            }
            if ($active !== []) {
                $recorder->recordBeacon($request, $t, $active);
            }
        } catch (\Throwable $e) {
            Log::warning('stats beacon error', ['error' => $e->getMessage()]);
        }

        return $this->silent();
    }

    private function silent(): Response
    {
        return response('', 204)->header('Cache-Control', 'no-store');
    }

    private function sameOrigin(Request $request): bool
    {
        $host = (string) $request->getHost();
        $origin = (string) ($request->headers->get('Origin') ?? '');
        $referer = (string) ($request->headers->get('Referer') ?? '');
        if ($origin !== '') {
            return parse_url($origin, PHP_URL_HOST) === $host;
        }
        if ($referer !== '') {
            return parse_url($referer, PHP_URL_HOST) === $host;
        }

        return false; // no source header at all → refuse (anti-abuse)
    }

    private function looksLikeBot(Request $request): bool
    {
        $ua = strtolower((string) $request->userAgent());
        if ($ua === '') {
            return true;
        }
        $patterns = (array) Settings::get('stats.bot_user_agents');
        foreach ($patterns as $needle) {
            if (str_contains($ua, strtolower((string) $needle))) {
                return true;
            }
        }

        return false;
    }
}
