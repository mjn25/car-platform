<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Ads\Support\AdAdminQuery;
use App\Modules\Ads\Support\AdAdminService;
use App\Modules\Ads\Support\AdClaimException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * C §10.1 — C1: the review queue. The source is ONLY pending_review ads
 * with review_mode=manual (oldest first). Opening a review page CLAIMS the
 * ad (§5.4); another admin's live claim shows the in-review notice and the
 * mutation endpoints answer 403 (C-T19). Reads go through AdAdminQuery;
 * the writes ONLY through AdAdminService (C-T23).
 */
final class AdminAdReviewController extends Controller
{
    public function index(Request $request): View
    {
        $ads = AdAdminQuery::queue();
        $claims = DB::table('review_claims')->whereIn('ad_id', $ads->pluck('id'))->get()->keyBy('ad_id');

        return view('admin.ads.review', [
            'ads' => $ads,
            'claims' => $claims,
            'adminId' => $this->admin($request)->id,
        ]);
    }

    /** Opening the review page claims the ad (or reports the other claimant). */
    public function show(Request $request, string $ad): View
    {
        $model = AdAdminQuery::find((int) $ad);

        $claimed = false;
        try {
            AdAdminService::claim($model, (int) $this->admin($request)->id);
        } catch (AdClaimException) {
            $claimed = true; // §8.4: read-only view while another admin holds it
        }

        $claim = DB::table('review_claims')->where('ad_id', (int) $ad)->first();

        return view('admin.ads.review-show', [
            'ad' => $model,
            'history' => AdAdminQuery::history((int) $ad),
            'claimed' => $claimed,
            'mine' => $claim !== null && (int) $claim->admin_id === (int) $this->admin($request)->id,
        ]);
    }

    /** §10.1: approve (T3) — claim-guarded and idempotent (C-T22). */
    public function approve(Request $request, string $ad): RedirectResponse
    {
        $model = AdAdminQuery::find((int) $ad);

        try {
            AdAdminService::approve($model, $this->admin($request));
        } catch (AdClaimException) {
            abort(403);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ads.review')->with('status', __('admin.ads.approved'));
    }

    /** §10.1: reject (T4) — the public reason is mandatory (C-T24). */
    public function reject(Request $request, string $ad): RedirectResponse
    {
        $request->validate(['reason_public' => ['required', 'string', 'max:1000']]);
        $model = AdAdminQuery::find((int) $ad);

        try {
            AdAdminService::reject($model, $this->admin($request), (string) $request->input('reason_public'), $request->filled('reason_internal') ? (string) $request->input('reason_internal') : null);
        } catch (AdClaimException) {
            abort(403);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.ads.review')->with('status', __('admin.ads.rejected'));
    }

    /** C §8.4: the claimant frees the ad before deciding. */
    public function release(Request $request, string $ad): RedirectResponse
    {
        $model = AdAdminQuery::find((int) $ad);
        AdAdminService::release($model, (int) $this->admin($request)->id);

        return redirect()->route('admin.ads.review')->with('status', __('admin.ads.claim_released'));
    }

    private function admin(Request $request): Admin
    {
        /** @var Admin|null $admin */
        $admin = $request->attributes->get('admin');
        abort_if(! $admin instanceof Admin, 403);

        return $admin;
    }
}
