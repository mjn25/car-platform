<?php

namespace App\Modules\Packages\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Support\OrderService;
use App\Modules\Packages\Support\PaymentsDisabledException;
use App\Modules\Packages\Support\PlanCatalog;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * M §8 — the ad-pack upgrade page and order creation (GET/POST
 * /panel/ads/{ad}/upgrade). The price shown comes from plan_prices at the
 * ad's brand tier; the POST accepts ONLY the plan code + the page's
 * idempotency key — never an amount (M-T02). A foreign ad is 404.
 */
final class AdUpgradeController extends Controller
{
    public function show(Request $request, int $ad): ViewContract
    {
        $ad = DB::table('ads')->where('id', $ad)->where('user_id', (int) $request->user()->id)
            ->whereNull('deleted_at')->first();
        if ($ad === null) {
            abort(404);
        }
        $tierId = PlanCatalog::tierForBrand((int) $ad->brand_id);

        $packs = collect(PlanCatalog::adPackPlans())->map(static function (object $plan) use ($tierId): object {
            $plan->price = PlanCatalog::priceOf((int) $plan->id, $tierId);
            $plan->features = PlanCatalog::features((int) $plan->id);

            return $plan;
        });

        return view('panel.upgrade', [
            'ad' => $ad,
            'packs' => $packs,
            'tierId' => $tierId,
            'paymentsEnabled' => (bool) Settings::get('payments.enabled'),
        ]);
    }

    public function store(Request $request, int $ad, OrderService $orders): RedirectResponse
    {
        $ad = DB::table('ads')->where('id', $ad)->where('user_id', (int) $request->user()->id)
            ->whereNull('deleted_at')->first();
        if ($ad === null) {
            abort(404);
        }
        $validated = $request->validate([
            'plan' => ['required', 'string', 'max:48'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $order = $orders->createAdPackOrder($request->user(), $ad, (string) $validated['plan'], $validated['idempotency_key'] ?? null);
            $init = $orders->sendToGateway($order);
        } catch (PaymentsDisabledException $e) {
            return back()->with('error', $e->getMessage()); // M-T03: no payment, a clear message
        }

        return redirect()->to($init['redirect_url']);
    }
}
