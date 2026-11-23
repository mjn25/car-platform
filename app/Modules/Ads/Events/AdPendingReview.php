<?php

namespace App\Modules\Ads\Events;

/**
 * E §12: dispatched after commit when a submit (or renew) lands in review.
 */
final class AdPendingReview
{
    public function __construct(
        public readonly int $adId,
        public readonly string $reviewMode, // auto|manual
        public readonly string $reason,     // submit|edit|renew
    ) {}
}
