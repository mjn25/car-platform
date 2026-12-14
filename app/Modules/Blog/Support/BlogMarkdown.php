<?php

namespace App\Modules\Blog\Support;

use Illuminate\Support\Str;

/**
 * US-C-27: the stored render of a post body. The same hardened Markdown
 * contract as the terms pages (A section 6.1): league/commonmark with raw
 * HTML stripped and unsafe links disabled — a script tag or a
 * javascript: href never survives into body_html. The sanitize test
 * (c_t60) pins the exact behaviour.
 */
final class BlogMarkdown
{
    private function __construct() {}

    public static function toHtml(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
