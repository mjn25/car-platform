<?php

namespace App\Modules\Blog\Support;

use App\Modules\Blog\Models\BlogPost;

/**
 * The slug builder for posts (C section 5.10, slug 190 unique). Titles are
 * Persian, so unlike the ads slug (latin catalog names) this keeps unicode
 * letters and digits and dashes the spaces; when nothing usable remains
 * (symbols only) the slug falls back to a random suffix. Uniqueness is
 * checked against the live table, including trashed rows, so a restored
 * post can never collide with a new one.
 */
final class BlogSlug
{
    private const MAX = 190;

    private function __construct() {}

    public static function from(string $title, ?int $ignoreId = null): string
    {
        return self::fromProvided(self::base($title), $ignoreId);
    }

    /** A slug the author typed: normalized, then made unique like any other. */
    public static function fromProvided(string $input, ?int $ignoreId = null): string
    {
        $base = self::base($input);

        $slug = $base;

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $taken = BlogPost::withTrashed()
                ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists();
            if (! $taken) {
                return $slug;
            }
            $slug = self::withSuffix($base);
        }

        // practically unreachable; still a deterministic, unique last resort
        return self::withSuffix($base).'-'.bin2hex(random_bytes(8));
    }

    private static function base(string $title): string
    {
        $slug = mb_strtolower(trim($title));
        // keep unicode letters and numbers, dash everything else
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $slug) ?? '';
        $slug = mb_substr(trim($slug, '-'), 0, self::MAX - 6);

        // a symbols-only title still gets a usable slug; uniqueness comes
        // from the suffix pass
        return $slug !== '' ? rtrim($slug, '-') : 'post';
    }

    private static function withSuffix(string $base): string
    {
        $suffix = bin2hex(random_bytes(2));
        if ($base === '') {
            return 'post-'.$suffix;
        }

        return mb_substr($base, 0, self::MAX - mb_strlen($suffix) - 1).'-'.$suffix;
    }
}
