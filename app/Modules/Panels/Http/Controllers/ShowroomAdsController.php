<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\AdHistoryQuery;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Panels\Support\BulkTooManyException;
use App\Modules\Panels\Support\ShowroomBulkService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * J §4.2 — the showroom ads TABLE: thumbnail, title, year, price, status,
 * the three counters' slot (module N fills them), filter by status and a
 * title search, paged at `showroom.list_page_size`, with the archive tab
 * as list-only rows. The bulk form posts to /showroom/ads/bulk/{action};
 * the server-side rules (cap, per-item results, typed ) live in
 * ShowroomBulkService (J-T12..T16).
 */
final class ShowroomAdsController extends Controller
{
    private const ARCHIVE = ['expired', 'sold', 'deleted', 'suspended'];

    private const STATUSES = ['active', 'pending_review', 'rejected', 'draft', ...self::ARCHIVE];

    public function index(Request $request): ViewContract
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'current');
        $status = (string) $request->query('status', '');
        $needle = trim((string) $request->query('q', ''));

        $base = AdHistoryQuery::forUser($user);
        $countBase = AdHistoryQuery::forUser($user);
        $counts = PanelHomeController::countsByStatus((array) $countBase->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all());

        $query = $base->whereIn('status', $tab === 'archive' ? self::ARCHIVE : array_diff(self::STATUSES, self::ARCHIVE));
        if (in_array($status, self::STATUSES, true)) {
            $query->where('status', $status);
        }

        $ads = $query->when($needle !== '', fn ($q) => $q->where('title', 'like', '%'.$needle.'%'))
            ->with(['images'])
            ->orderByDesc('last_activated_at')
            ->orderByDesc('id')
            ->paginate(max(10, (int) Settings::get('showroom.list_page_size')))
            ->withQueryString();

        $cityIds = collect($ads->items())->map(static fn ($ad): ?int => $ad->city_id)->filter()->unique()->values()->all();
        $cityNames = $cityIds === [] ? collect() : DB::table('cities')->whereIn('id', $cityIds)->pluck('name_fa', 'id');

        return view('showroom.ads', [
            'ads' => $ads,
            'tab' => $tab === 'archive' ? 'archive' : 'current',
            'counts' => $counts,
            'needle' => $needle,
            'status' => $status,
            'cityNames' => $cityNames,
            'summary' => $request->session()->get('bulk_summary'),
        ]);
    }

    /** POST /showroom/ads/bulk/{action} — bump | renew | mark-sold | delete. */
    public function bulk(Request $request, string $action): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required'],
        ]);

        if ($action === 'delete' && (string) $request->input('confirm') !== __('panel.bulk.confirm_word')) {
            return back()->withErrors(['confirm' => __('panel.bulk.confirm_required')]);
        }

        try {
            $summary = ShowroomBulkService::run($action, $request->user(), $validated['ids']);
        } catch (BulkTooManyException $e) {
            return back()->withErrors(['ids' => $e->getMessage()]);
        }

        return back()->with('bulk_summary', $summary);
    }
}
