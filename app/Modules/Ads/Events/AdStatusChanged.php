<?php

namespace App\Modules\Ads\Events;

/**
 * E §12: dispatched after commit for every status transition.
 */
final class AdStatusChanged
{
    public function __construct(
        public readonly int $adId,
        public readonly string $from,
        public readonly string $to,
        public readonly string $actor, // user|admin|system
        public readonly ?string $rule,
    ) {}
}
