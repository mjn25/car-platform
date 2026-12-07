<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\Reauth;
use App\Modules\Packages\Support\EntitlementService;
use App\Modules\Packages\Support\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * M §7.4 — the money side of C: the orders list, the manual refund mark
 * (owner + Re-auth + reason, M-T24) and the manual entitlement grant with
 * a REQUIRED reason (M §4.3, M-T23). Reads never touch gateway data; the
 * mutations log critically.
 */
final class AdminOrdersController extends Controller
{
    public function index(): View
    {
        $orders = DB::table('orders')->orderByDesc('id')->limit(100)->get();
        $rows = [];
        foreach ($orders as $order) {
            $order->items = DB::table('order_items')->where('order_id', (int) $order->id)->get();
            $order->invoice_number = DB::table('invoices')->where('order_id', (int) $order->id)->value('number');
            $rows[] = $order;
        }

        return view('admin.orders.index', ['orders' => $rows]);
    }

    public function refund(Request $request, int $order, RefundService $refunds): RedirectResponse
    {
        $admin = $this->admin($request);
        // M-T24: owner-level action — the C re-auth window or the current
        // password on the form, exactly like the settings second confirm
        if (! Reauth::passes($request, $admin)) {
            return back()->with('error', __('packages.admin.reauth_required'));
        }
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        $refunds->markRefunded($order, $admin, (string) $validated['reason']);

        return back()->with('status', __('packages.admin.refund_done'));
    }

    public function grant(Request $request, int $ad, EntitlementService $entitlements): RedirectResponse
    {
        $validated = $request->validate([
            'kind' => ['required', 'string', 'max:24'],
            'reason' => ['required', 'string', 'min:5', 'max:300'], // M-T23: no reason → rejected
        ]);
        $adRow = DB::table('ads')->where('id', $ad)->whereNull('deleted_at')->first();
        if ($adRow === null) {
            abort(404);
        }
        $entitlements->grantAsAdmin($adRow, (string) $validated['kind'], $this->admin($request), (string) $validated['reason']);

        return back()->with('status', __('packages.admin.grant_done'));
    }

    public function revoke(Request $request, int $entitlement, EntitlementService $entitlements): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        $entitlements->revokeAsAdmin($entitlement, $this->admin($request), (string) $validated['reason']);

        return back()->with('status', __('packages.admin.revoke_done'));
    }

    /** C §6: the admin panel user rides the request attributes (admin.auth). */
    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        assert($admin instanceof Admin);

        return $admin;
    }
}
