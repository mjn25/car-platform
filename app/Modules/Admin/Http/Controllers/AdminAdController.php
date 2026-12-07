<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Ads\Support\AdAdminQuery;
use App\Modules\Ads\Support\AdAdminService;
use App\Modules\Ads\Support\AdValidationException;
use App\Modules\Core\Contracts\AdStatsDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use RuntimeException;

/**
 * C §10.2 — C2: every ad, its detail, the admin field edit and the
 * suspend/unsuspend actions. Reads go through AdAdminQuery and mutations
 * ONLY through AdAdminService (C-T23); the private fields (contact_phone,
 * admin_note) render here for ads.view_private holders.
 */
final class AdminAdController extends Controller
{
    /** The list with the status filter and the id/title search (§8.6). */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        return view('admin.ads.index', [
            'ads' => AdAdminQuery::list($status, $search),
            'statuses' => AdAdminQuery::statuses(),
            'filters' => ['status' => $status, 'search' => $search],
        ]);
    }

    /** The detail: every field, the private ones included, history and revisions. */
    public function show(Request $request, string $ad): View
    {
        $model = AdAdminQuery::findWithTrashed((int) $ad);

        return view('admin.ads.show', [
            'ad' => $model,
            'history' => AdAdminQuery::history((int) $ad),
            'canEdit' => $this->admin($request)->can('ads.edit'),
            'canEditLocked' => $this->admin($request)->can('ads.edit_locked'),
            'canSuspend' => $this->admin($request)->can('ads.suspend'),
            // N §7 (N-T26): the read-only counters for ads.view holders, reached
            // ONLY through the Core contract (never N's tables directly)
            'stats' => $this->admin($request)->can('ads.view')
                ? app(AdStatsDirectory::class)->countersForAd((int) $ad)
                : null,
        ]);
    }

    /** The admin edit form (free fields; the locked ones marked with a star). */
    public function edit(Request $request, string $ad): View
    {
        $model = AdAdminQuery::findWithTrashed((int) $ad);

        return view('admin.ads.edit', [
            'ad' => $model,
            'canEditLocked' => $this->admin($request)->can('ads.edit_locked'),
        ]);
    }

    /** The PUT: row_version + E §7 validation + the ads.edit_locked gate. */
    public function update(Request $request, string $ad): RedirectResponse
    {
        $model = AdAdminQuery::findWithTrashed((int) $ad);
        $input = $request->only(['price', 'price_type', 'sale_type', 'city_id', 'color', 'fuel_type', 'gearbox', 'body_condition', 'mileage', 'description', 'brand_id', 'model_id', 'trim_id', 'year', 'condition', 'reason', 'row_version']);

        try {
            AdAdminService::edit($model, $this->admin($request), $input, $this->admin($request)->can('ads.edit_locked'));
        } catch (AdValidationException $e) {
            return back()->withErrors($e->errors)->withInput();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ads.show', $model->id)->with('status', __('admin.ads.edited'));
    }

    /** §10.2 (T10): suspend with both reasons. */
    public function suspend(Request $request, string $ad): RedirectResponse
    {
        $model = AdAdminQuery::findWithTrashed((int) $ad);

        try {
            AdAdminService::suspend($model, $this->admin($request), (string) $request->input('reason_public'), (string) $request->input('reason'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('admin.ads.suspended'));
    }

    /** §10.2 (T11): lift the suspension. */
    public function unsuspend(Request $request, string $ad): RedirectResponse
    {
        $model = AdAdminQuery::findWithTrashed((int) $ad);

        try {
            AdAdminService::unsuspend($model, $this->admin($request));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('admin.ads.unsuspended'));
    }

    private function admin(Request $request): Admin
    {
        /** @var Admin|null $admin */
        $admin = $request->attributes->get('admin');
        abort_if(! $admin instanceof Admin, 403);

        return $admin;
    }
}
