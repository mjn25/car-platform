<?php

namespace App\Modules\Blog\Support;

use App\Modules\Blog\Models\BlogCategory;
use App\Modules\Blog\Models\BlogPost;
use App\Modules\Blog\Models\BlogPostRevision;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The read contract of the admin blog pages (module C renders them, the
 * queries live HERE so module C never imports the Blog models — the same
 * seam as AdAdminQuery/AdAdminService for the ad pages). Rows are returned
 * untyped on purpose.
 */
final class BlogAdminQuery
{
    public const PER_PAGE = 25;

    private function __construct() {}

    /**
     * The management list with status/search filters, newest first.
     *
     * @param  array{status: string, search: string}  $filters
     * @return LengthAwarePaginator<int, BlogPost>
     */
    public static function search(array $filters): LengthAwarePaginator
    {
        return BlogPost::withTrashed()
            ->when($filters['status'] !== '', static function ($q) use ($filters): void {
                if ($filters['status'] === 'deleted') {
                    $q->onlyTrashed();
                } else {
                    $q->where('status', $filters['status'])->whereNull('deleted_at');
                }
            })
            ->when($filters['search'] !== '', static function ($q) use ($filters): void {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['search']).'%';
                $q->where(static fn ($w) => $w->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** One post for the edit/preview pages (trashed included for restore). */
    public static function postById(int $id): ?object
    {
        return BlogPost::withTrashed()->find($id);
    }

    /** The categories for the form select and the management page.
     *
     * @return list<BlogCategory>
     */
    public static function categories(): array
    {
        return BlogCategory::query()->orderBy('name')->get()->all();
    }

    /** One category by id (the toggle action). */
    public static function categoryById(int $id): ?object
    {
        return BlogCategory::query()->find($id);
    }

    /** The revisions of a post, newest first (the doc keeps the last 20).
     *
     * @return list<BlogPostRevision>
     */
    public static function revisions(int $postId): array
    {
        return BlogPostRevision::query()
            ->where('post_id', $postId)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->all();
    }

    /** A new category (the slug is built from the name, uniqueness auto). */
    public static function createCategory(string $name, string $description, int $adminId): void
    {
        $base = BlogSlug::fromProvided($name);
        $slug = $base;
        $attempt = 0;
        while (BlogCategory::query()->where('slug', $slug)->exists() && $attempt < 50) {
            $slug = $base.'-'.bin2hex(random_bytes(2));
            $attempt++;
        }

        $category = BlogCategory::query()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'is_active' => true,
        ]);

        AuditLogger::record(
            'blog_category.created',
            Actor::admin($adminId),
            Subject::make('blog_category', (int) $category->id),
            [],
            false
        );
    }

    /** Deactivate/activate a category (the posts keep the reference). */
    public static function toggleCategory(int $categoryId, int $adminId): void
    {
        $category = BlogCategory::query()->lockForUpdate()->find($categoryId);
        if ($category === null) {
            return;
        }

        $category->is_active = ! $category->is_active;
        $category->save();

        AuditLogger::record(
            'blog_category.toggled',
            Actor::admin($adminId),
            Subject::make('blog_category', $categoryId),
            ['active' => $category->is_active ? '1' : '0'],
            false
        );
    }
}
