<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Blog\Support\BlogCovers;
use App\Modules\Blog\Support\BlogPublicQuery;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Response;

/**
 * Module P — the public blog (US-C-27). ONLY published posts are visible:
 * a soft-deleted post answers a PERMANENT 410 (it is gone from the world),
 * every other state (draft/scheduled/archived) a TEMPORARY 404 — the same
 * E-T59 SEO rule the ads surface follows. The show page renders the
 * sanitized body_html (never the authored markdown), the SEO meta block
 * (title/description/canonical/OpenGraph) and the Article JSON-LD.
 */
final class PublicBlogController extends Controller
{
    public function index(): ViewContract
    {
        return view('public.blog.index', [
            'posts' => BlogPublicQuery::index((string) request()->query('category', '')),
            'categories' => BlogPublicQuery::categories(),
            'categoryNames' => BlogPublicQuery::categoryNamesById(),
        ]);
    }

    public function show(string $slug): ViewContract|Response
    {
        // the slugs are lowercase letters/digits (any script) with dashes
        if (! preg_match('/^[\p{L}\p{N}][\p{L}\p{N}-]{0,189}$/u', $slug)) {
            abort(404);
        }

        $post = BlogPublicQuery::findBySlug($slug);

        if ($post === null) {
            abort(404); // draft/scheduled/archived/unknown — TEMPORARY
        }

        if ($post->deleted_at !== null) {
            // permanent: the post is gone from the world — no content leaks
            return response()
                ->view('public.blog.gone', [], 410)
                ->header('X-Robots-Tag', 'noindex');
        }

        return view('public.blog.show', [
            'post' => $post,
            'coverUrl' => BlogCovers::url($post->featured_image_path),
        ]);
    }
}
