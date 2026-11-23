<?php

namespace App\Modules\Ads\Events;

/**
 * E §12: dispatched after commit when the submit pipeline accepted an ad.
 */
final class AdSubmitted
{
    public function __construct(
        public readonly int $adId,
        public readonly int $userId,
        public readonly string $outcome, // pending_review
    ) {}
}
