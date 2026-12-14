<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Blog\Support\BlogAdminQuery;
use App\Modules\Blog\Support\BlogCovers;
use App\Modules\Blog\Support\PostService;
use App\Modules\Blog\Support\PostServiceException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * P section 10.6 (US-C-27): the blog management pages. The permission
 * matrix: list/edit/preview with blog.view, create/update with blog.write,
 * publish/archive with blog.publish, delete/restore with blog.delete —
 * the system blogger role holds view/write only, so an author without
 * blog.publish can never publish or delete (C-T61). The writes go ONLY
 * through the Blog PostService; the posts resolve through BlogAdminQuery
 * (module C never imports other modules' models).
 */
final class AdminBlogPostController extends Controller
{
    /** @var list<string> */
    private const STATUSES = ['draft', 'scheduled', 'published', 'archived', 'deleted'];

    public function index(Request $request): View
    {
        $filters = [
            'status' => (string) $request->query('status', ''),
            'search' => trim((string) $request->query('search', '')),
        ];

        $posts = BlogAdminQuery::search($filters);

        return view('admin.blog.index', [
            'posts' => $posts,
            'filters' => $filters,
            'statuses' => self::STATUSES,
            'admin' => $this->admin($request),
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.form', [
            'post' => null,
            'categories' => BlogAdminQuery::categories(),
            'revisions' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // the intent buttons carry the publish/archive transitions: the
        // dedicated routes carry the middleware gate, the FORM intent is
        // checked here (an author without blog.publish can never publish)
        $this->gateIntent($request);

        $validated = $this->validated($request);

        try {
            $coverPath = $this->cover($request);
            $post = app(PostService::class)->create((int) $this->admin($request)->id, $validated, $coverPath);
        } catch (PostServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.blog.edit', ['post' => $post->id])
            ->with('status', __('blog.panel.saved'));
    }

    public function edit(string $post): View
    {
        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null) {
            abort(404);
        }

        return view('admin.blog.form', [
            'post' => $row,
            'categories' => BlogAdminQuery::categories(),
            'revisions' => BlogAdminQuery::revisions((int) $row->id),
        ]);
    }

    /** The preview renders the same article view as the public page — noindex. */
    public function preview(Request $request, string $post): View
    {
        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null) {
            abort(404);
        }

        return view('admin.blog.preview', [
            'post' => $row,
            'coverUrl' => BlogCovers::url($row->featured_image_path),
        ]);
    }

    public function update(Request $request, string $post): RedirectResponse
    {
        $this->gateIntent($request);

        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null || $row->deleted_at !== null) {
            abort(404);
        }

        $validated = $this->validated($request);

        try {
            $coverPath = $this->cover($request);
            app(PostService::class)->update(
                (int) $this->admin($request)->id,
                $row,
                $validated,
                $coverPath,
                (int) $request->input('row_version', '0')
            );
        } catch (PostServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.blog.edit', ['post' => $row->id])
            ->with('status', __('blog.panel.saved'));
    }

    /** The publish button — blog.publish (the blogger role never reaches it). */
    public function publish(Request $request, string $post): RedirectResponse
    {
        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null) {
            abort(404);
        }

        try {
            app(PostService::class)->publish((int) $this->admin($request)->id, $row);
        } catch (PostServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('blog.panel.published'));
    }

    public function archive(Request $request, string $post): RedirectResponse
    {
        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null) {
            abort(404);
        }

        try {
            app(PostService::class)->archive((int) $this->admin($request)->id, $row);
        } catch (PostServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('blog.panel.archived'));
    }

    /** Soft delete — the public URL turns into the permanent 410. */
    public function destroy(Request $request, string $post): RedirectResponse
    {
        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null || $row->deleted_at !== null) {
            abort(404);
        }

        app(PostService::class)->destroy((int) $this->admin($request)->id, $row);

        return redirect()->route('admin.blog')->with('status', __('blog.panel.deleted'));
    }

    /** The restorable side of the soft delete (US-C-27: restorable in the panel). */
    public function restore(Request $request, string $post): RedirectResponse
    {
        $row = BlogAdminQuery::postById((int) $post);
        if ($row === null || $row->deleted_at === null) {
            abort(404);
        }

        app(PostService::class)->restore((int) $this->admin($request)->id, $row);

        return redirect()->route('admin.blog.edit', ['post' => $row->id])
            ->with('status', __('blog.panel.restored'));
    }

    /** The publish/archive intents need blog.publish even on the form path. */
    private function gateIntent(Request $request): void
    {
        $intent = (string) $request->input('intent', 'draft');
        if (in_array($intent, ['publish', 'archive'], true) && ! $this->admin($request)->can('blog.publish')) {
            abort(403);
        }
    }

    /**
     * The shared field validation (C section 5.10 limits: title 180,
     * excerpt 300, seo_title 70, seo_description 160). The alt-text rule
     * and the intent transitions live in the service.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body_markdown' => ['required', 'string', 'min:3', 'max:100000'],
            'category_id' => ['nullable', 'integer', Rule::exists('post_categories', 'id')],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'canonical_url' => ['nullable', 'string', 'max:500', 'url'],
            'alt_text' => ['nullable', 'string', 'max:300'],
            'allow_comments' => ['nullable', 'boolean'],
            'remove_cover' => ['nullable', 'boolean'],
            'scheduled_at' => ['nullable', 'date', 'after_or_equal:now - 1 minute'],
            'intent' => ['required', 'string', 'in:draft,schedule,publish,archive'],
        ]);
    }

    /** The uploaded cover through the hardened ads pipeline (or null). */
    private function cover(Request $request): ?string
    {
        if (! $request->hasFile('featured_image') || ! $request->file('featured_image')->isValid()) {
            return null;
        }

        return BlogCovers::store($request->file('featured_image')); // PostServiceException carries the message
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        \assert($admin instanceof Admin);

        return $admin;
    }
}
