<?php

namespace App\Modules\Ads\Events;

/**
 * E §12: an ad was bumped up (§8.3 — free quota until monetization).
 * Listeners: G (freshness ordering), N (stats). Fires after commit.
 */
final class AdBumped
{
    public function __construct(
        public readonly int $adId,
    ) {}
}
