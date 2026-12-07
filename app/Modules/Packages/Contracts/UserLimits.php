<?php

namespace App\Modules\Packages\Contracts;

/**
 * M §7.1 — the ceiling bundle F consumes. Values come from the user's
 * active plan (module M) or, for a plan-less user, from the global
 * settings. F NEVER reads M's tables directly.
 */
final class UserLimits
{
    public function __construct(
        public readonly int $maxActiveAds,
        public readonly int $maxSubmitPerDay,
        public readonly int $minIntervalSeconds,
        public readonly int $maxSimilarSameModelYear,
        public readonly int $maxSimilarSameModelYearColor,
        public readonly int $manualBumpPerDay,
    ) {}
}
