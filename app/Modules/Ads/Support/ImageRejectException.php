<?php

namespace App\Modules\Ads\Support;

use RuntimeException;

/**
 * A file the upload pipeline refuses (E §9.1). The user message is what the
 * owner sees next to the file name; the internal note names the step for
 * whoever reads the logs — it never carries file content or paths.
 */
final class ImageRejectException extends RuntimeException
{
    public function __construct(
        public readonly string $userMessage,
        ?string $internal = null,
    ) {
        parent::__construct($internal ?? $userMessage);
    }
}
