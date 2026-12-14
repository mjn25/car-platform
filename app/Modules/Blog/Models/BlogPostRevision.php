<?php

namespace App\Modules\Blog\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * C section 5.10: the (last 20 kept) revision snapshot of a post edit —
 * title, body and SEO fields as they were BEFORE the change.
 *
 * @property int $id
 * @property int $post_id
 * @property array<string, mixed> $snapshot
 * @property int|null $changed_by_admin_id
 */
final class BlogPostRevision extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'post_revisions';

    protected $fillable = ['post_id', 'snapshot', 'changed_by_admin_id', 'created_at'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime:6',
        ];
    }
}
