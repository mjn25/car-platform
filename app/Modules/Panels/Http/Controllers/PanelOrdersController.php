<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View as ViewContract;

/**
 * J §3.4 — the user's orders (module M renders real ones later). In the
 * free phase the page honestly says there are none yet.
 */
final class PanelOrdersController extends Controller
{
    public function index(): ViewContract
    {
        return view('panel.orders');
    }
}
