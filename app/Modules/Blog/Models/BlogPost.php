<?php

namespace App\Modules\Blog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * C section 5.10: a blog post. The status machine is
 * draft -> (scheduled_at set) scheduled -> published -> archived, with the
 * soft-delete layer on top (the public surface answers 410 for deleted
 * posts, US-C-27; the panel can restore them). body_markdown is the source
 * of truth; body_html is the sanitized render written at every save.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string $body_markdown
 * @property string $body_html
 * @property string|null $featured_image_path
 * @property string|null $alt_text
 * @property int|null $category_id
 * @property string $status
 * @property string|null $scheduled_at
 * @property string|null $published_at
 * @property int $author_admin_id
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $canonical_url
 * @property bool $allow_comments
 * @property int $row_version
 */
final class BlogPost extends Model
{
    use SoftDeletes;

    /** C section 5.10: the doc's table name (not the Laravel plural guess). */
    protected $table = 'posts';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SCHEDULED,
        self::STATUS_PUBLISHED,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body_markdown',
        'body_html',
        'featured_image_path',
        'alt_text',
        'category_id',
        'status',
        'scheduled_at',
        'published_at',
        'author_admin_id',
        'seo_title',
        'seo_description',
        'canonical_url',
        'allow_comments',
        'row_version',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime:6',
            'published_at' => 'datetime:6',
            'updated_at' => 'datetime:6',
            'allow_comments' => 'boolean',
            'row_version' => 'integer',
            'deleted_at' => 'datetime:6',
        ];
    }

    /** The post is visible on the public blog. */
    public function isPublic(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /** The SEO title falls back to the plain title when the author left it empty. */
    public function metaTitle(): string
    {
        $seo = trim((string) $this->seo_title);

        return $seo !== '' ? $seo : $this->title;
    }

    /** The SEO description falls back to the excerpt. */
    public function metaDescription(): string
    {
        $seo = trim((string) $this->seo_description);
        if ($seo !== '') {
            return $seo;
        }

        return mb_substr(trim((string) $this->excerpt), 0, 160);
    }
}
