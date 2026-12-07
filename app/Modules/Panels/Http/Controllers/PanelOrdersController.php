<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Packages\Support\OrderQuery;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;

/**
 * J §3.4 — the personal user's orders (M §8): real orders with the items
 * and the invoice number now that the payments slice lands them.
 */
final class PanelOrdersController extends Controller
{
    public function index(Request $request): ViewContract
    {
        return view('panel.orders', [
            'orders' => OrderQuery::forUser($request->user()),
        ]);
    }
}
