<?php

namespace App\Modules\Packages\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Packages\Support\VerifyService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * M §8 — GET /pay/callback/{gateway}: no auth, no CSRF; the ONLY accepted
 * proof is the server-side verify (M §6.1.5). Throttled hard; details are
 * shown ONLY to the order's owner (M-T25 by construction).
 */
final class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, string $gateway, VerifyService $verify): ViewContract
    {
        $authority = (string) $request->query('authority', '');
        $result = $verify->handleCallback($gateway, $authority);

        $order = null;
        $invoiceNumber = null;
        if ($result['order_id'] > 0) {
            $order = DB::table('orders')->where('id', (int) $result['order_id'])->first();
            $mine = $order !== null && $request->user() !== null && (int) $order->user_id === (int) $request->user()->id;
            if (! $mine) {
                $order = null; // a foreign or guest viewer gets only the bare status
            } else {
                $invoiceNumber = DB::table('invoices')->where('order_id', (int) $order->id)->value('number');
            }
        }

        return view('packages.callback', [
            'status' => (string) $result['status'],
            'order' => $order,
            'invoiceNumber' => $invoiceNumber,
        ]);
    }
}
