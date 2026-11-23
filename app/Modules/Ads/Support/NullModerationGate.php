<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Contracts\AdDraftData;
use App\Modules\Ads\Contracts\LimitResult;
use App\Modules\Ads\Contracts\ModerationDecision;
use App\Modules\Ads\Contracts\ModerationGate;

/**
 * E §3: stands in for module F while it does not exist — no violations, no
 * limits, everything approved. MUST be bound ONLY in local/testing
 * (E-T50: production without F refuses to boot).
 */
final class NullModerationGate implements ModerationGate
{
    /** @return array<string, string> */
    public function contentViolations(AdDraftData $d): array
    {
        return [];
    }

    public function checkLimits(object $user, ?object $ad, string $action): LimitResult
    {
        return LimitResult::ok();
    }

    public function evaluate(object $ad): ModerationDecision
    {
        return ModerationDecision::approve('NULL_GATE');
    }
}
