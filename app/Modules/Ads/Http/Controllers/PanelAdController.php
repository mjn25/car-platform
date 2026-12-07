<?php

namespace App\Modules\Ads\Http\Controllers;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdImage;
use App\Modules\Ads\Support\AdCloner;
use App\Modules\Ads\Support\AdFieldEditor;
use App\Modules\Ads\Support\AdImageException;
use App\Modules\Ads\Support\AdImageService;
use App\Modules\Ads\Support\AdService;
use App\Modules\Ads\Support\AdSubmitException;
use App\Modules\Ads\Support\AdValidationException;
use App\Modules\Ads\Support\AdValidator;
use App\Modules\Ads\Support\ImageLimits;
use App\Modules\Ads\Support\ImageStorage;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use RuntimeException;

/**
 * E §13.1/§13.2: the owner panel flows — create draft, edit draft (soft
 * save), submit (full pipeline) [S4]; upload, delete and reorder the
 * pictures [S5, E §9]. {ad} resolves ONLY through the signed-in user's rows:
 * a foreign ad answers 404, never 403 (existence is not disclosed).
 * Middleware: auth + terms.accepted + user.active (+ throttle:ads-upload on
 * the upload route).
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
        if (! in_array((string) $model->status, [Ad::STATUS_DRAFT, Ad::STATUS_REJECTED, Ad::STATUS_ACTIVE], true)) {
            // §11.4: the four list-only statuses have no detail page — the
            // list they belong to arrives with module J; until then the
            // preview page keeps showing them
            return redirect()->route('panel.ads.preview', $model->id);
        }

        return view('panel.ads.edit', $this->pageData($model));
    }

    public function update(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        if ((string) $model->status === Ad::STATUS_DRAFT) {
            // §6.3: the draft save is SOFT; the full checks run at submit
            try {
                AdService::saveDraft($model, (int) $request->user()->id, $request->only(AdValidator::fields()));
            } catch (AdValidationException $e) {
                return back()->withErrors($e->errors)->withInput();
            } catch (AdSubmitException|RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }

            return redirect()->route('panel.ads.edit', $model->id)->with('status', __('ads.panel.saved'));
        }

        // §8.1: the edit session of a SUBMITTED ad — rejected is a plain
        // save, an active ad goes back to review (T12)
        try {
            $result = AdFieldEditor::edit(
                $model,
                (int) $request->user()->id,
                $request->all(),
                (int) $request->input('row_version', -1),
            );
        } catch (AdValidationException $e) {
            return redirect()->route('panel.ads.edit', $model->id)->withErrors($e->errors)->withInput();
        } catch (AdSubmitException $e) {
            // the stale form of §8.1 step 1 is a FORM error
            return redirect()->route('panel.ads.edit', $model->id)
                ->withErrors(['row_version' => $e->getMessage()])->withInput();
        }

        if (! $result['changed']) {
            return $this->imagesRedirect($model)->with('status', __('ads.panel.no_change'));
        }
        if ($result['reviewed']) {
            return redirect()->route('panel.ads.preview', $model->id)
                ->with('status', __('ads.panel.edited_review'));
        }

        return redirect()->route('panel.ads.edit', $model->id)
            ->with('status', __('ads.panel.saved_rejected'));
    }

    /** §8.4 (T8): the owner marks the ad sold — it leaves the market immediately. */
    public function markSold(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        try {
            AdService::markSold($model, (int) $request->user()->id);
        } catch (AdSubmitException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        return $this->imagesRedirect($model)->with('status', __('ads.panel.marked_sold'));
    }

    /** §8.2 (T7): the owner renews an EXPIRED ad — back to review, fresh lifetime on approval. */
    public function renew(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        try {
            AdService::renew($model, $request->user());
        } catch (AdSubmitException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        return $this->imagesRedirect($model)->with('status', __('ads.panel.renewed'));
    }

    /** §8.3: the owner bumps an ACTIVE ad (free quota until monetization). */
    public function bump(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        try {
            AdService::bump($model, (int) $request->user()->id);
        } catch (AdSubmitException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        return $this->imagesRedirect($model)->with('status', __('ads.panel.bumped'));
    }

    /** §8.4 (T9): the owner deletes the ad (soft — the purge belongs to module L). */
    public function destroy(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAdWithTrashed($request, (int) $ad);

        try {
            AdService::delete($model, (int) $request->user()->id);
        } catch (AdSubmitException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        // the ad is gone for the owner too; the "my ads" list arrives with module J
        return redirect()->route('panel.ads.create')->with('status', __('ads.panel.deleted'));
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

    /** E §13.1 + J §4.3: the duplicate action — a NEW draft from an INACTIVE ad. */
    public function duplicate(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);
        if (! AdCloner::isCloneable((string) $model->status)) {
            abort(403); // duplicates exist only from the archive (the tab rows)
        }

        $copy = AdCloner::toDraft($model, $request->user());

        return redirect()->route('panel.ads.edit', $copy->id)
            ->with('status', __('ads.panel.duplicated'));
    }

    /** §11.4: pending_review = read-only preview (no form, no editing). */
    public function preview(Request $request, string $ad): View|RedirectResponse
    {
        $model = $this->resolveAd($request, (int) $ad);

        if ($model->status === Ad::STATUS_DRAFT) {
            return redirect()->route('panel.ads.edit', $model->id);
        }

        return view('panel.ads.preview', $this->pageData($model));
    }

    /**
     * E §9.1: upload — POST /panel/ads/{ad}/images. Every file is judged on
     * its own: the good ones are stored, each bad one gets its message
     * (session key image_errors), and the page says how many arrived.
     */
    public function uploadImages(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAdWithTrashed($request, (int) $ad);

        try {
            $result = app(AdImageService::class)->upload(
                $model,
                (int) $request->user()->id,
                self::uploadedFiles($request)
            );
        } catch (AdImageException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        $redirect = $this->imagesRedirect($model);

        if ($result['stored'] > 0) {
            // a published ad went back to review (T12); otherwise the pictures simply arrived
            $redirect->with('status', $result['reviewed']
                ? __('ads.panel.edited_review')
                : __('ads.images.added', ['n' => $result['stored']]));
        }
        if ($result['errors'] !== []) {
            $redirect->with('image_errors', $result['errors']);
        }

        return $redirect;
    }

    /** E §9.2: delete — DELETE /panel/ads/{ad}/images/{image} (soft: the files stay for the purge). */
    public function destroyImage(Request $request, string $ad, string $image): RedirectResponse
    {
        $model = $this->resolveAdWithTrashed($request, (int) $ad);

        try {
            $reviewed = app(AdImageService::class)->remove($model, (int) $request->user()->id, (int) $image);
        } catch (AdImageException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        return $this->imagesRedirect($model)->with(
            'status',
            $reviewed ? __('ads.panel.edited_review') : __('ads.images.removed')
        );
    }

    /**
     * E §9.2: order — PATCH /panel/ads/{ad}/images/order with ids[] = every
     * live picture of the ad, in the wanted order (1 = the main picture).
     */
    public function reorderImages(Request $request, string $ad): RedirectResponse
    {
        $model = $this->resolveAdWithTrashed($request, (int) $ad);
        $ids = $request->input('ids', []);

        try {
            $result = app(AdImageService::class)->reorder(
                $model,
                (int) $request->user()->id,
                array_values(is_array($ids) ? $ids : [$ids])
            );
        } catch (AdImageException $e) {
            return $this->imagesRedirect($model)->with('error', $e->getMessage());
        }

        return $this->imagesRedirect($model)->with(
            'status',
            match (true) {
                ! $result['changed'] => __('ads.panel.no_change'),    // §8.1 step 3: the order it already has
                $result['reviewed'] => __('ads.panel.edited_review'), // a published ad went back to review
                default => __('ads.images.reordered'),
            }
        );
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

    /**
     * The same, for the picture routes: a deleted ad of the owner is found
     * on purpose (E-T51) so that the service answers 403 and not 404.
     */
    private function resolveAdWithTrashed(Request $request, int $id): Ad
    {
        $ad = Ad::withTrashed()->find($id);
        if ($ad === null || (int) $ad->user_id !== (int) $request->user()->id) {
            abort(404);
        }

        return $ad;
    }

    /**
     * What the request carried under "images" — an empty field of the form
     * (no file chosen) included; the service tells the owner about it. Each
     * entry is re-checked inside the service, so nothing here trusts the
     * shape of the request.
     *
     * @return list<UploadedFile>
     */
    private static function uploadedFiles(Request $request): array
    {
        $files = $request->file('images');
        if (! is_array($files)) {
            return [];
        }

        return array_values($files);
    }

    /**
     * Back to where the owner came from: the edit page while the ad is a
     * draft, the preview page for every other status (a published ad is in
     * review after a real change, which is the preview page too).
     */
    private function imagesRedirect(Ad $ad): RedirectResponse
    {
        return redirect()->route(
            $ad->status === Ad::STATUS_DRAFT ? 'panel.ads.edit' : 'panel.ads.preview',
            $ad->id
        );
    }

    /**
     * What both panel pages need for the pictures (E §9): the live ones in
     * display order, the limits for the hint, and whether anything may be
     * changed here — the service decides that, the page only follows.
     *
     * @return array{ad: Ad, images: list<array{id: int, position: int, url: string, width: int, height: int}>, canManageImages: bool, imageLimits: ImageLimits, maxImages: int}
     */
    private function pageData(Ad $ad): array
    {
        $images = AdImage::query()
            ->where('ad_id', $ad->id)
            ->whereNull('deleted_at')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(static fn (AdImage $image): array => [
                'id' => (int) $image->id,
                'position' => (int) $image->position,
                'url' => ImageStorage::url((string) $image->path_thumb),
                'width' => (int) $image->width,
                'height' => (int) $image->height,
            ])
            ->all();

        return [
            'ad' => $ad,
            'images' => $images,
            'canManageImages' => AdImageService::editable($ad),
            'imageLimits' => ImageLimits::fromSettings(),
            'maxImages' => (int) Settings::get('ads.max_images'),
            // E §8.1: these freeze at the first submit — the form disables them
            'lockedFields' => $ad->first_submitted_at !== null ? AdFieldEditor::LOCKED : [],
        ];
    }
}
