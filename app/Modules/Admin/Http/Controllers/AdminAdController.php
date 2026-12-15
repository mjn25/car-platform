<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Ads\Support\AdAdminCreation;
use App\Modules\Ads\Support\AdAdminQuery;
use App\Modules\Ads\Support\AdAdminService;
use App\Modules\Ads\Support\AdSubmitException;
use App\Modules\Ads\Support\AdValidationException;
use App\Modules\Core\Contracts\AdStatsDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Support\UserAdminQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * C §10.2 — C2: every ad, its detail, the admin field edit and the
 * suspend/unsuspend actions. Reads go through AdAdminQuery and mutations
 * ONLY through AdAdminService (C-T23); the private fields (contact_phone,
 * admin_note) render here for ads.view_private holders.
 *
 * US-ADM-01: an admin with ads.create_for_user opens an ad ON BEHALF of a
 * user — the phone picker finds the owner, the form carries the §7 fields
 * and the pictures, and the write rides AdAdminCreation (Ads module) so
 * the machine, the limits and the moderation stay the owner flow's own.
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

    /**
     * US-ADM-01 step 1: the phone picker (and the form once the owner is
     * found). Without a phone, or with an unknown one, only the picker card
     * renders.
     */
    public function create(Request $request): View
    {
        $phone = trim((string) ($request->input('phone') ?? $request->query('phone', '')));
        $target = null;

        if ($phone !== '') {
            $found = UserAdminQuery::search(['search' => $phone], 5, 1);
            $target = $found['rows'][0] ?? null;
        }

        return view('admin.ads.create', [
            'target' => $target,
            'searchedPhone' => $phone,
            'enums' => AdAdminQuery::formEnums(),
            'brands' => DB::table('brands')->where('is_active', true)->orderBy('id')->get(['id', 'name_fa']),
            'models' => DB::table('car_models')->where('is_active', true)->orderBy('id')->get(['id', 'name_fa', 'brand_id']),
            'cities' => DB::table('cities')->where('is_active', true)->orderBy('id')->get(['id', 'name_fa']),
            'colors' => DB::table('colors')->where('is_active', true)->orderBy('id')->get(['id', 'name_fa']),
        ]);
    }

    /** US-ADM-01 step 2: create the ad for the chosen owner (draft or submit). */
    public function store(Request $request): RedirectResponse
    {
        $enums = AdAdminQuery::formEnums();
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'brand_id' => ['required', 'integer', 'min:1'],
            'model_id' => ['required', 'integer', 'min:1'],
            'trim_id' => ['nullable', 'integer', 'min:1'],
            'year' => ['required', 'integer', 'min:1340', 'max:2100'],
            'year_calendar' => ['required', 'string', 'in:'.implode(',', $enums['calendars'])],
            'condition' => ['required', 'string', 'in:'.implode(',', $enums['conditions'])],
            'city_id' => ['required', 'integer', 'min:1'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'color_id' => ['required', 'integer', 'min:1'],
            'fuel_type' => ['required', 'string', 'in:'.implode(',', $enums['fuel_types'])],
            'gearbox' => ['required', 'string', 'in:'.implode(',', $enums['gearboxes'])],
            'body_condition' => ['nullable', 'string', 'in:'.implode(',', $enums['body_conditions'])],
            'sale_type' => ['required', 'string', 'in:'.implode(',', $enums['sale_types'])],
            'price_type' => ['required', 'string', 'in:'.implode(',', $enums['price_types'])],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string', 'max:5000'],
            'intent' => ['required', 'string', 'in:draft,submit'],
        ]);

        $target = app(UserDirectory::class)->find((int) $validated['user_id']);
        if ($target === null) {
            return redirect()->route('admin.ads.create')
                ->with('error', __('admin.ads.create.owner_missing'))
                ->withInput();
        }

        $fieldInput = collect($validated)->except(['user_id', 'intent'])->all();

        try {
            $result = AdAdminCreation::create(
                (int) $this->admin($request)->id,
                $target,
                $fieldInput,
                (array) $request->file('images', []),
                $validated['intent'] === 'submit'
            );
        } catch (AdValidationException $e) {
            return back()->withInput()->withErrors($e->errors);
        } catch (AdSubmitException|RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $result['submitted']
            ? __('admin.ads.create.submitted')
            : __('admin.ads.create.drafted');
        if ($result['image_errors'] !== []) {
            $message .= ' '.__('admin.ads.create.image_errors', ['n' => count($result['image_errors'])]);
        }

        return redirect()->route('admin.ads.show', ['ad' => (int) $result['ad']->id])->with('status', $message);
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
