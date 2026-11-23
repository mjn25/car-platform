<?php

namespace App\Modules\Ads\Http\Controllers;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdService;
use App\Modules\Ads\Support\AdSubmitException;
use App\Modules\Ads\Support\AdValidationException;
use App\Modules\Ads\Support\AdValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use RuntimeException;

/**
 * E §13.1/§13.2: the owner panel flows of slice S4 — create draft, edit
 * draft (soft save), submit (full pipeline). {ad} resolves ONLY through the
 * signed-in user's rows: a foreign ad answers 404, never 403 (existence is
 * not disclosed). Middleware: auth + terms.accepted + user.active.
 */
final class PanelAdController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        try {
            $ad = AdService::createDraft($request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.ads.edit', $ad->id);
    }

    public function edit(Request $request, string $ad): View|RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);
        if ($model->status !== Ad::STATUS_DRAFT) {
            // only the draft edit page exists in S4 (rejected edit = S6,
            // pending preview has its own read-only page)
            return redirect()->route('panel.ads.preview', $model->id);
        }

        return view('panel.ads.edit', ['ad' => $model]);
    }

    public function update(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        try {
            AdService::saveDraft($model, (int) $request->user()->id, $request->only(AdValidator::fields()));
        } catch (AdValidationException $e) {
            return back()->withErrors($e->errors)->withInput();
        } catch (AdSubmitException|RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.ads.edit', $model->id)->with('status', __('ads.panel.saved'));
    }

    /** §6.2: submit — success lands on the read-only preview page. */
    public function submit(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        try {
            $submitted = AdService::submit($model, $request->user());
        } catch (AdValidationException $e) {
            return back()->withErrors($e->errors)->withInput();
        } catch (AdSubmitException|RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.ads.preview', $submitted->id)
            ->with('status', __('ads.panel.submitted'));
    }

    /** §11.4: pending_review = read-only preview (no form, no editing). */
    public function preview(Request $request, string $ad): View|RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        if ($model->status === Ad::STATUS_DRAFT) {
            return redirect()->route('panel.ads.edit', $model->id);
        }

        return view('panel.ads.preview', ['ad' => $model]);
    }

    /** §13.1: ownership-only binding — 404 for everyone else. */
    private function resolveAd(Request $request, int $id): Ad
    {
        $ad = Ad::query()->find($id);
        if ($ad === null || (int) $ad->user_id !== (int) $request->user()->id) {
            abort(404);
        }

        return $ad;
    }
}
