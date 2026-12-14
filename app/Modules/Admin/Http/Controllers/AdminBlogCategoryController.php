<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Blog\Support\BlogAdminQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * P section 10.6 (US-C-27 companion): the category management of the blog.
 * Create and (de)activate with blog.write; the list itself is blog.view.
 * A deactivated category keeps its posts; there is no delete on purpose
 * (posts reference the id and no FK cascade exists).
 */
final class AdminBlogCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.blog.categories', [
            'categories' => BlogAdminQuery::categories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        BlogAdminQuery::createCategory(
            trim($validated['name']),
            trim((string) ($validated['description'] ?? '')),
            (int) $this->admin($request)->id
        );

        return redirect()->route('admin.blog.categories')->with('status', __('blog.panel.category_created'));
    }

    public function toggle(Request $request, string $category): RedirectResponse
    {
        $row = BlogAdminQuery::categoryById((int) $category);
        if ($row === null) {
            abort(404);
        }

        BlogAdminQuery::toggleCategory((int) $row->id, (int) $this->admin($request)->id);

        return redirect()->route('admin.blog.categories')->with('status', __('blog.panel.category_toggled'));
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        \assert($admin instanceof Admin);

        return $admin;
    }
}
