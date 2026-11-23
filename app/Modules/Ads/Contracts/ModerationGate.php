<?php

namespace App\Modules\Ads\Contracts;

/**
 * E §3: the interface module F implements. E depends on NOTHING from F —
 * no circular dependency. Until F exists, NullModerationGate is bound in
 * local/testing ONLY; in production a missing F blocks the public launch
 * (E-T50).
 */
interface ModerationGate
{
    /** Hard content errors → the ad stays draft/rejected. [ViolationCode => public message]
     *
     * @return array<string, string>
     */
    public function contentViolations(AdDraftData $d): array;

    /** Hard limits → not a rejection; the ad stays draft/rejected with a retry time. */
    public function checkLimits(object $user, ?object $ad, string $action): LimitResult;

    /** Final decision for a pending ad: approve | review | reject. */
    public function evaluate(object $ad): ModerationDecision;
}
