<?php

namespace App\Modules\Identity\Support;

/**
 * Successful OTP verification result. User lookup and session branching
 * (B §6.B1 step 9) belong to the HTTP story.
 */
final class OtpVerification
{
    public function __construct(
        public readonly string $phone,
        public readonly int $otpCodeId,
    ) {}
}
