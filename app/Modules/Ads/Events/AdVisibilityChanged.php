<?php

namespace App\Modules\Ads\Events;

/**
 * E §12: public visibility changed. temporary=true → pending review (404
 * temporarily, NOT 410); temporary=false → expired/sold/deleted/suspended (410).
 * Listeners: G (cache, sitemap).
 */
final class AdVisibilityChanged
{
    public function __construct(
        public readonly int $adId,
        public readonly bool $becamePublic,
        public readonly bool $temporary,
    ) {}
}
