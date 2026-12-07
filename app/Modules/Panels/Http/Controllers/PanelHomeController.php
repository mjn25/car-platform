<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\AdHistoryQuery;
use App\Modules\Identity\Support\UserMessageService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;

/**
 * J §2/§3 — the personal dashboard: a plain  plus
 * the tab counts and the unread support-message badge (J-T10). The heavy
 * work lives in the ads list; this page stays a light lobby.
 */
final class PanelHomeController extends Controller
{
    public function index(Request $request): ViewContract
    {
        $counts = self::countsByStatus((array) AdHistoryQuery::forUser($request->user())
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all());

        return view('panel.home', [
            'counts' => $counts,
            'unreadMessages' => UserMessageService::unreadCount($request->user()),
        ]);
    }

    /** @param  array<string, mixed>  $plucked
     * @return array<string, int> all eight statuses present, zeroed by default
     */
    public static function countsByStatus(array $plucked): array
    {
        $labels = ['active', 'pending_review', 'rejected', 'draft', 'expired', 'sold', 'deleted', 'suspended'];
        $counts = [];
        foreach ($labels as $status) {
            $counts[$status] = (int) ($plucked[$status] ?? 0);
        }

        return $counts;
    }
}
