<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\HomeCards\CardRegistry;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * C §10.0 (C0): the panel home. Cards are permission-filtered server-side
 * (each role sees ONLY its own cards, C-T32) and fed by CardRegistry, which
 * caches module AdminQuery data for 60 seconds. The menu is a skeleton:
 * entries of not-yet-implemented modules render as non-links.
 */
final class AdminHomeController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->attributes->get('admin');

        return view('admin.home', [
            'admin' => $admin instanceof Admin ? $admin : AdminAuth::current($request),
            'cards' => CardRegistry::data(),
        ]);
    }
}
