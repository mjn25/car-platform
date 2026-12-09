<?php

namespace App\Modules\Ads\Http\Controllers;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdService;
use App\Modules\Ads\Support\AdValidationException;
use App\Modules\Ads\Support\AdValidator;
use App\Modules\Ads\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * DS-05 §21 — the stepped Blade wizard over the SAME draft machinery:
 * every step is one page under /ads/new/{step}; the per-step submit is
 * the SOFT draft save (§6.3 — only the keys the step carries), the last
 * step publishes through the existing full pipeline (AdService::submit)
 * and lands on the §21 Success screen. No new validation, no new route
 * semantics for the classic form — the two flows share AdService.
 */
final class WizardController extends Controller
{
    /** §21: the five reference steps in order. */
    public const STEPS = ['vehicle', 'price', 'specs', 'health', 'final'];

    /** §21 header map: the fields each step renders. */
    private const STEP_FIELDS = [
        1 => ['brand_id', 'model_id', 'trim_id', 'year_calendar', 'year', 'condition', 'city_id', 'mileage'],
        2 => ['sale_type', 'price_type', 'price', 'down_payment', 'installment_count', 'installment_amount'],
        3 => ['fuel_type', 'gearbox', 'color_id'],
        4 => ['body_condition'],
        5 => ['description'],
    ];

    /** /ads/new — starts one draft, then step 1 (E §6.1 T1). */
    public function start(Request $request): RedirectResponse
    {
        try {
            $ad = AdService::createDraft($request->user());
        } catch (RuntimeException $e) {
            return redirect()->route('panel.ads.index')->with('toast', [
                'message' => $e->getMessage(), 'variant' => 'error',
            ]);
        }

        return redirect()->route('panel.ads.wizard.step', ['ad' => $ad->id, 'step' => 1])
            ->with('toast', ['message' => __('ads.wizard.draft_started'), 'variant' => 'green']);
    }

    /** GET /ads/new/{step} — the page of one step, filled from the draft. */
    public function step(Request $request, int $ad, int $step): View|RedirectResponse
    {
        if (! isset(self::STEP_FIELDS[$step])) {
            abort(404);
        }
        $model = $this->resolveAd($request, $ad);
        if (! in_array((string) $model->status, [Ad::STATUS_DRAFT, Ad::STATUS_REJECTED, Ad::STATUS_ACTIVE], true)) {
            return redirect()->route('panel.ads.preview', $model->id);
        }

        return view('wizard.step'.$step, $this->pageData($model, $step));
    }

    /** POST /ads/new/{step}/save — the soft save, then the next step. */
    public function save(Request $request, int $ad, int $step): RedirectResponse
    {
        if (! isset(self::STEP_FIELDS[$step])) {
            abort(404);
        }
        $model = $this->resolveAd($request, $ad);
        $keys = array_values(array_intersect(self::STEP_FIELDS[$step], AdValidator::fields()));

        try {
            AdService::saveDraft($model, (int) $request->user()->id, $request->only($keys));
        } catch (AdValidationException $e) {
            return back()->withErrors($e->errors)->withInput()->with('toast', [
                'message' => __('ads.wizard.fix_errors'), 'variant' => 'error',
            ]);
        } catch (RuntimeException $e) {
            return back()->with('toast', ['message' => $e->getMessage(), 'variant' => 'error']);
        }

        if ($request->query('redirect') === 'stay') {
            return redirect()->route('panel.ads.index')
                ->with('toast', ['message' => __('ads.wizard.saved'), 'variant' => 'green']);
        }

        $next = $step < 5 ? $step + 1 : 5;

        return redirect()->route('panel.ads.wizard.step', ['ad' => $model->id, 'step' => $next])
            ->with('toast', ['message' => __('ads.wizard.saved'), 'variant' => 'green']);
    }

    /** POST /ads/new/publish — the full pipeline, then the Success screen. */
    public function publish(Request $request, int $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, $ad);

        // §21: the publish button rides the description form — persist the
        // final-step keys softly first, then run the full pipeline
        if ($request->hasAny(array_intersect(self::STEP_FIELDS[5], AdValidator::fields()))) {
            try {
                AdService::saveDraft($model, (int) $request->user()->id,
                    $request->only(array_intersect(self::STEP_FIELDS[5], AdValidator::fields())));
            } catch (AdValidationException $e) {
                return back()->withErrors($e->errors)->withInput()->with('toast', [
                    'message' => __('ads.wizard.fix_errors'), 'variant' => 'error',
                ]);
            }
        }

        try {
            $submitted = AdService::submit($model, $request->user());
        } catch (AdValidationException $e) {
            return back()->withErrors($e->errors)->withInput()->with('toast', [
                'message' => __('ads.wizard.fix_errors'), 'variant' => 'error',
            ]);
        } catch (RuntimeException $e) {
            return back()->with('toast', ['message' => $e->getMessage(), 'variant' => 'error']);
        }

        return redirect()->route('panel.ads.wizard.done')->with('wizard_done', $submitted->id);
    }

    /** GET /ads/new/done — §21 SuccessScreen (publish vs draft variants). */
    public function done(Request $request): View
    {
        return view('wizard.done', [
            'published' => (bool) session('wizard_done'),
            'adId' => (int) session('wizard_done', 0),
        ]);
    }

    private function resolveAd(Request $request, int $id): Ad
    {
        $ad = Ad::query()->find($id);
        if ($ad === null || (int) $ad->user_id !== (int) $request->user()->id) {
            abort(404);
        }

        return $ad;
    }

    /** The shared view payload: catalog lists + the draft + step meta. */
    /** @return array<string, mixed> The view payload of every step. */
    private function pageData(Ad $ad, int $step): array
    {
        return [
            'ad' => $ad,
            'step' => $step,
            'steps' => self::STEPS,
            'brands' => DB::table('brands')->where('is_active', true)->orderBy('name_fa')->get(),
            'models' => DB::table('car_models')->where('brand_id', (int) $ad->brand_id)->where('is_active', true)->orderBy('name_fa')->get(),
            'cities' => DB::table('cities')->where('is_active', true)->orderBy('name_fa')->get(),
            'colors' => DB::table('colors')->where('is_active', true)->orderBy('name_fa')->get(),
            'images' => $this->adImages($ad),
        ];
    }

    /** The draft's pictures, shaped like the panel partial (url + id). */
    /** @return list<array{id: int, url: string}> The draft's pictures. */
    private function adImages(Ad $ad): array
    {
        $rows = DB::table('ad_images')->where('ad_id', (int) $ad->id)->orderBy('position')->orderBy('id')->get();

        return $rows->map(fn ($row) => [
            'id' => (int) $row->id,
            'url' => ImageStorage::url((string) $row->path_thumb),
        ])->all();
    }
}
