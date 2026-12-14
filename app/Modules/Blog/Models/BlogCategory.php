<?php

namespace App\Modules\Blog\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * C section 5.10: a blog category. Referenced by posts.category_id (plain
 * index, no FK); a deactivated category keeps its posts.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $is_active
 */
final class BlogCategory extends Model
{
    protected $table = 'post_categories';

    protected $fillable = ['name', 'slug', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
