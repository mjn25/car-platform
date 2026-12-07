<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\AdHistoryQuery;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * J §3.1 — , TABBED by status: active | pending | rejected |
 * draft | archive (the four inactive states). The archive tab renders
 * LIST-ONLY rows (E §11.4): a summary row with no detail page and no
 * edit — only renew (expired, inside the window) and duplicate. Rows
 * beyond the retention window never render (they still exist in the
 * DB until the purge), the page size comes from `panel.list_page_size`,
 * and a title search filters the current tab (J-T05..T09).
 */
final class PanelAdsListController extends Controller
{
    private const TABS = [
        'active' => ['active'],
        'pending' => ['pending_review'],
        'rejected' => ['rejected'],
        'draft' => ['draft'],
        'archive' => ['expired', 'sold', 'deleted', 'suspended'],
    ];

    public function index(Request $request): ViewContract
    {
        $tab = (string) $request->query('tab', 'active');
        if (! isset(self::TABS[$tab])) {
            $tab = 'active';
        }
        $needle = trim((string) $request->query('q', ''));

        $base = AdHistoryQuery::forUser($request->user());
        $countBase = AdHistoryQuery::forUser($request->user());
        $counts = PanelHomeController::countsByStatus((array) $countBase->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all());

        $ads = $base->whereIn('status', self::TABS[$tab])
            ->when($needle !== '', fn ($query) => $query->where('title', 'like', '%'.$needle.'%'))
            ->with(['images'])
            ->orderByDesc('last_activated_at')
            ->orderByDesc('id')
            ->paginate(max(5, (int) Settings::get('panel.list_page_size')))
            ->withQueryString();

        $cityIds = collect($ads->items())->map(static fn ($ad): ?int => $ad->city_id)->filter()->unique()->values()->all();
        $cityNames = $cityIds === []
            ? collect()
            : DB::table('cities')->whereIn('id', $cityIds)->pluck('name_fa', 'id');

        return view('panel.ads.index', [
            'ads' => $ads,
            'tab' => $tab,
            'counts' => $counts,
            'needle' => $needle,
            'cityNames' => $cityNames,
        ]);
    }
}
