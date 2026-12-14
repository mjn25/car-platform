<?php

namespace App\Modules\Blog\Support;

use RuntimeException;

/**
 * A refused blog mutation: the message is the owner-facing Persian line
 * from lang/fa/blog.php; the message KEY travels so the controller never
 * renders raw internals.
 */
final class PostServiceException extends RuntimeException
{
    public function __construct(
        public readonly string $messageKey,
    ) {
        parent::__construct(__('blog.panel.'.$messageKey));
    }
}
