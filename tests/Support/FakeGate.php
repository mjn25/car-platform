<?php

namespace Tests\Support;

use App\Modules\Ads\Contracts\AdDraftData;
use App\Modules\Ads\Contracts\LimitResult;
use App\Modules\Ads\Contracts\ModerationDecision;
use App\Modules\Ads\Contracts\ModerationGate;
use Closure;

/**
 * Configurable ModerationGate for feature tests (module F does not exist).
 */
final class FakeGate implements ModerationGate
{
    /** @var array<string, string> */
    public array $violations = [];

    public ?LimitResult $limits = null;

    public ?ModerationDecision $decision = null;

    /** Optional per-ad decision override (used for partial job failures). */
    public ?Closure $evaluateUsing = null;

    public function contentViolations(AdDraftData $d): array
    {
        return $this->violations;
    }

    public function checkLimits(object $user, ?object $ad, string $action): LimitResult
    {
        return $this->limits ?? LimitResult::ok();
    }

    public function evaluate(object $ad): ModerationDecision
    {
        if ($this->evaluateUsing !== null) {
            $decision = ($this->evaluateUsing)($ad);
            if ($decision !== null) {
                return $decision;
            }
        }

        return $this->decision ?? ModerationDecision::approve();
    }
}
