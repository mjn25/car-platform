<?php

namespace App\Modules\Ads\Contracts;

/**
 * E §3: result of checkLimits — ok, or exceeded with a public reason and the
 * time after which the user may retry. NOT a rejection of the ad.
 */
final class LimitResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $reason = null,
        public readonly ?\DateTimeInterface $retryAt = null,
    ) {}

    public static function ok(): self
    {
        return new self(true);
    }

    public static function exceeded(string $reason, ?\DateTimeInterface $retryAt = null): self
    {
        return new self(false, $reason, $retryAt);
    }
}
