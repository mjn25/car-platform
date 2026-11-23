<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * C §10.0 (C0): the panel home. In this slice it shows only the signed-in
 * admin and the logout; the permission-filtered cards arrive with their
 * modules. Home carries no permission gate (any enrolled admin may land).
 */
final class AdminHomeController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->attributes->get('admin');

        return view('admin.home', [
            'admin' => $admin instanceof Admin ? $admin : AdminAuth::current($request),
            'roles' => $admin instanceof Admin ? $admin->roleNames() : [],
        ]);
    }
}
