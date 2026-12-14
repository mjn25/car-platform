<?php

namespace App\Modules\Blog\Support;

use App\Modules\Blog\Models\BlogCategory;
use App\Modules\Blog\Models\BlogPost;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * The read contract of the PUBLIC blog (module P pages rendered by
 * PublicSite). Like AdPublicListing for ads: only PUBLISHED posts exist
 * here, a soft-deleted post is reported as gone (410), and every other
 * state is a temporary 404 the caller decides on. PublicSite never imports
 * the Blog models — it consumes whatever these methods return.
 */
final class BlogPublicQuery
{
    private const PER_PAGE = 12;

    private function __construct() {}

    /** The published posts for the index page, newest first (category by slug).
     *
     * @return LengthAwarePaginator<int, BlogPost>
     */
    public static function index(?string $categorySlug = null): LengthAwarePaginator
    {
        $categoryId = null;
        if ($categorySlug !== null && $categorySlug !== '') {
            $categoryId = DB::table('post_categories')->where('slug', $categorySlug)->where('is_active', true)->value('id');
            if ($categoryId === null) {
                $categoryId = 0; // an unknown category filter yields an honest empty list
            }
        }

        return BlogPost::query()
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->when($categoryId !== null, static fn ($q) => $q->where('category_id', $categoryId))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** The active categories for the index filter chips.
     *
     * @return list<BlogCategory>
     */
    public static function categories(): array
    {
        return BlogCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->all();
    }

    /**
     * One post for the show page by slug. null = unknown or not published
     * (a temporary 404); gone = soft-deleted (a permanent 410).
     */
    public static function findBySlug(string $slug): ?object
    {
        $trashed = BlogPost::withTrashed()
            ->where('slug', $slug)
            ->first();

        if ($trashed === null) {
            return null;
        }

        if ($trashed->deleted_at !== null) {
            return $trashed; // the caller checks deleted_at and answers 410
        }

        if ($trashed->status !== BlogPost::STATUS_PUBLISHED) {
            return null; // draft/scheduled/archived: temporary, never 410
        }

        return $trashed;
    }

    /** The sitemap rows: published posts with their last relevant timestamp.
     *
     * @return array<int, array{slug: string, lastmod: CarbonInterface|string|null}>
     */
    public static function sitemapRows(): array
    {
        return BlogPost::query()
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->orderByDesc('published_at')
            ->limit(2000)
            ->get(['id', 'slug', 'published_at', 'updated_at'])
            ->map(static fn ($post): array => [
                'slug' => (string) $post->slug,
                'lastmod' => $post->updated_at ?? $post->published_at,
            ])
            ->values()
            ->all();
    }

    /** The category names for a set of post rows (one query, for lists).
     *
     * @return array<int, string>
     */
    public static function categoryNamesById(): array
    {
        return DB::table('post_categories')->pluck('name', 'id')->all();
    }
}
