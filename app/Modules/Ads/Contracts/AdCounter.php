<?php

namespace App\Modules\Ads\Contracts;

use Carbon\CarbonInterface;

/**
 * E §3: E implements this; F counts limits through it (no direct table reads).
 */
interface AdCounter
{
    public function submittedSince(object $user, CarbonInterface $since): int;

    public function activeCount(object $user): int;

    public function lastSubmittedAt(object $user): ?CarbonInterface;
}
