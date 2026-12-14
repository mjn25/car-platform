<?php

namespace App\Modules\Blog\Support;

use App\Modules\Blog\Models\BlogPost;
use App\Modules\Blog\Models\BlogPostRevision;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Support\Facades\DB;

/**
 * US-C-27 (C section 10.6): the ONLY write path of the admin blog. The
 * status machine is draft -> scheduled -> published -> archived plus the
 * soft-delete layer; the sanitized body_html is written at every save; a
 * real content change writes a revision snapshot (title/body/SEO) and
 * bumps row_version (the optimistic edit lock). The publish/delete
 * PERMISSION gates live in the controller (blog.publish / blog.delete);
 * the service keeps the transitions, the slug freeze and the audits
 * honest regardless of the caller.
 */
final class PostService
{
    /** The revision snapshot fields (doc: title, body, seo). */
    private const REVISION_FIELDS = [
        'title', 'slug', 'excerpt', 'body_markdown', 'featured_image_path',
        'alt_text', 'category_id', 'seo_title', 'seo_description', 'canonical_url',
    ];

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(int $adminId, array $validated, ?string $coverPath): BlogPost
    {
        $post = new BlogPost;
        $post->author_admin_id = $adminId;
        $post->row_version = 1;
        $post->status = BlogPost::STATUS_DRAFT;
        $post->fill($this->contentAttributes($post, $validated, $coverPath));
        $post->slug = $this->resolveSlug($validated, $post->title);
        $this->applyIntent($post, (string) ($validated['intent'] ?? 'draft'), $validated);
        $post->save();

        AuditLogger::record(
            'post.created',
            Actor::admin($adminId),
            Subject::make('post', (int) $post->id),
            [],
            false
        );

        return $post;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(int $adminId, BlogPost $post, array $validated, ?string $coverPath, int $rowVersion): BlogPost
    {
        if ($rowVersion !== (int) $post->row_version) {
            throw new PostServiceException('row_version_conflict');
        }

        $newSlug = $this->resolveSlug($validated, trim((string) $validated['title']), (int) $post->id);
        if ($post->status === BlogPost::STATUS_PUBLISHED && $newSlug !== (string) $post->slug) {
            // the public URL of a published post is frozen; the canonical_url
            // field is the SEO-safe way to point to it from another address
            throw new PostServiceException('slug_locked');
        }

        $changed = [];
        foreach ($this->contentAttributes($post, $validated, $coverPath) as $field => $value) {
            if ((string) $post->getAttribute($field) !== (string) $value) {
                $changed[] = $field;
                $post->setAttribute($field, $value);
            }
        }

        if ($newSlug !== (string) $post->slug) {
            $changed[] = 'slug';
            $post->slug = $newSlug;
        }

        $wasPublic = $post->status;
        $oldCover = (string) ($post->getOriginal('featured_image_path') ?? '');

        // the intent transition first: an illegal one must leave NOTHING
        // behind (no revision row, no save)
        $this->applyIntent($post, (string) ($validated['intent'] ?? 'draft'), $validated);

        if ($changed !== [] || $post->isDirty()) {
            $post->row_version = (int) $post->row_version + 1;

            DB::transaction(function () use ($post, $adminId, $changed): void {
                if ($changed !== []) {
                    BlogPostRevision::query()->create([
                        'post_id' => (int) $post->id,
                        'snapshot' => collect(self::REVISION_FIELDS)
                            ->mapWithKeys(static fn (string $field): array => [$field => $post->getOriginal($field)])
                            ->all(),
                        'changed_by_admin_id' => $adminId,
                        'created_at' => now('UTC'),
                    ]);
                }
                $post->save();
            });
        }

        // a replaced or removed cover: the old file goes away (best effort)
        if (in_array('featured_image_path', $changed, true) && $oldCover !== ''
            && $oldCover !== (string) ($post->featured_image_path ?? '')) {
            BlogCovers::discard($oldCover);
        }

        if ($changed !== []) {
            AuditLogger::record(
                'post.updated',
                Actor::admin($adminId),
                Subject::make('post', (int) $post->id),
                ['fields' => implode(',', $changed)],
                false
            );
        }

        // the intent may have moved the publication state — audit it
        if ($wasPublic !== $post->status) {
            $event = match ($post->status) {
                BlogPost::STATUS_PUBLISHED => 'post.published',
                BlogPost::STATUS_ARCHIVED => 'post.archived',
                default => null,
            };
            if ($event !== null) {
                AuditLogger::record(
                    $event,
                    Actor::admin($adminId),
                    Subject::make('post', (int) $post->id),
                    [],
                    false
                );
            }
        }

        return $post;
    }

    /** draft|scheduled -> published (idempotent no-op on a second click). */
    public function publish(int $adminId, BlogPost $post): void
    {
        if ($post->status === BlogPost::STATUS_PUBLISHED) {
            return;
        }

        if ($post->status === BlogPost::STATUS_ARCHIVED) {
            throw new PostServiceException('archived_not_publishable');
        }

        $post->status = BlogPost::STATUS_PUBLISHED;
        $post->published_at = $post->scheduled_at ?? now('UTC');
        $post->save();

        AuditLogger::record(
            'post.published',
            Actor::admin($adminId),
            Subject::make('post', (int) $post->id),
            [],
            false
        );
    }

    /** draft|scheduled -> archived is refused; only a published post archives. */
    public function archive(int $adminId, BlogPost $post): void
    {
        if ($post->status !== BlogPost::STATUS_PUBLISHED) {
            throw new PostServiceException('only_published_archivable');
        }

        $post->status = BlogPost::STATUS_ARCHIVED;
        $post->save();

        AuditLogger::record(
            'post.archived',
            Actor::admin($adminId),
            Subject::make('post', (int) $post->id),
            [],
            false
        );
    }

    /** The soft-deleted post leaves the public surface (410) but stays restorable. */
    public function destroy(int $adminId, BlogPost $post): void
    {
        $post->delete();

        AuditLogger::record(
            'post.deleted',
            Actor::admin($adminId),
            Subject::make('post', (int) $post->id),
            [],
            false
        );
    }

    /** The soft-deleted post comes back; the public URL works again. */
    public function restore(int $adminId, BlogPost $post): void
    {
        $post->restore();

        AuditLogger::record(
            'post.restored',
            Actor::admin($adminId),
            Subject::make('post', (int) $post->id),
            [],
            false
        );
    }

    /**
     * blog:publish-scheduled (US-C-27): publish ONLY the due scheduled
     * posts; a second run is a no-op. Returns the number published.
     */
    public static function publishDueScheduled(): int
    {
        $due = BlogPost::query()
            ->where('status', BlogPost::STATUS_SCHEDULED)
            ->where('scheduled_at', '<=', now('UTC'))
            ->get();

        foreach ($due as $post) {
            $post->status = BlogPost::STATUS_PUBLISHED;
            $post->published_at = $post->scheduled_at;
            $post->save();

            AuditLogger::record(
                'post.published',
                Actor::system(),
                Subject::make('post', (int) $post->id),
                [],
                false
            );
        }

        return $due->count();
    }

    /**
     * The intent buttons of the form: save / schedule / publish / archive.
     * The PERMISSION was checked by the controller; here only the legal
     * transition is enforced.
     *
     * @param  array<string, mixed>  $validated
     */
    private function applyIntent(BlogPost $post, string $intent, array $validated): void
    {
        switch ($intent) {
            case 'schedule':
                if ($post->status === BlogPost::STATUS_PUBLISHED) {
                    throw new PostServiceException('published_no_reschedule');
                }
                $post->status = BlogPost::STATUS_SCHEDULED;
                $post->scheduled_at = $validated['scheduled_at'] ?? null;
                if ($post->scheduled_at === null) {
                    throw new PostServiceException('schedule_time_required');
                }
                break;
            case 'publish':
                if ($post->status === BlogPost::STATUS_ARCHIVED) {
                    throw new PostServiceException('archived_not_publishable');
                }
                if ($post->status !== BlogPost::STATUS_PUBLISHED) {
                    $post->status = BlogPost::STATUS_PUBLISHED;
                    $post->published_at = $post->scheduled_at ?? now('UTC');
                }
                break;
            case 'archive':
                if ($post->status !== BlogPost::STATUS_PUBLISHED) {
                    throw new PostServiceException('only_published_archivable');
                }
                $post->status = BlogPost::STATUS_ARCHIVED;
                break;
            case 'draft':
            default:
                if ($post->status === BlogPost::STATUS_PUBLISHED) {
                    break; // saving a published post keeps it published
                }
                $post->status = BlogPost::STATUS_DRAFT;
                $post->scheduled_at = null;
                break;
        }
    }

    /**
     * The slug from the form (when the author filled one) or from the
     * title; uniqueness comes from BlogSlug.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveSlug(array $validated, string $title, ?int $ignoreId = null): string
    {
        $provided = trim((string) ($validated['slug'] ?? ''));

        return $provided !== ''
            ? BlogSlug::fromProvided($provided, $ignoreId)
            : BlogSlug::from($title, $ignoreId);
    }

    /**
     * The content attributes of one save, with the US-C-27 alt-text rule:
     * a cover without alt text is refused (save AND publish).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function contentAttributes(BlogPost $existing, array $validated, ?string $coverPath): array
    {
        $isPersisted = $existing->exists;

        $cover = match (true) {
            $coverPath !== null => $coverPath,
            $isPersisted && ($validated['remove_cover'] ?? false) === true => '',
            $isPersisted => (string) $existing->featured_image_path,
            default => '',
        };

        $attributes = [
            'title' => trim((string) $validated['title']),
            'excerpt' => trim((string) ($validated['excerpt'] ?? '')),
            'body_markdown' => (string) $validated['body_markdown'],
            'body_html' => BlogMarkdown::toHtml((string) $validated['body_markdown']),
            'category_id' => $validated['category_id'] ?? null,
            'seo_title' => trim((string) ($validated['seo_title'] ?? '')),
            'seo_description' => trim((string) ($validated['seo_description'] ?? '')),
            'canonical_url' => trim((string) ($validated['canonical_url'] ?? '')),
            'allow_comments' => (bool) ($validated['allow_comments'] ?? false),
            'alt_text' => trim((string) ($validated['alt_text'] ?? '')),
            'featured_image_path' => $cover === '' ? null : $cover,
        ];

        if ($attributes['featured_image_path'] !== null && $attributes['alt_text'] === '') {
            throw new PostServiceException('alt_required');
        }

        return $attributes;
    }
}
