<?php

namespace App\Modules\Ads\Contracts;

/**
 * E §3: the final moderation decision for one ad — approve | review | reject,
 * always carrying a rule code; reject carries both reasons.
 */
final class ModerationDecision
{
    public const APPROVE = 'approve';

    public const REVIEW = 'review';

    public const REJECT = 'reject';

    public function __construct(
        public readonly string $decision,       // APPROVE|REVIEW|REJECT
        public readonly string $ruleCode,
        public readonly ?string $publicReason = null,
        public readonly ?string $internalNote = null,
    ) {}

    public static function approve(string $ruleCode = 'AUTO_OK'): self
    {
        return new self(self::APPROVE, $ruleCode);
    }

    public static function review(string $ruleCode, ?string $internalNote = null): self
    {
        return new self(self::REVIEW, $ruleCode, null, $internalNote);
    }

    public static function reject(string $ruleCode, string $publicReason, string $internalNote): self
    {
        return new self(self::REJECT, $ruleCode, $publicReason, $internalNote);
    }
}
