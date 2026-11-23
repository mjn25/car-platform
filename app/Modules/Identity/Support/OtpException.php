<?php

namespace App\Modules\Identity\Support;

use RuntimeException;

/**
 * Failure of an OTP operation with a machine-readable reason. Controllers
 * (next story) map reasons to localized messages.
 */
final class OtpException extends RuntimeException
{
    public const INVALID_PHONE = 'invalid_phone';

    public const INVALID_CODE = 'invalid_code';

    public const LOCKED = 'locked';

    public const COOLDOWN = 'cooldown';

    public const PHONE_HOURLY_LIMIT = 'phone_hourly_limit';

    public const IP_MINUTE_LIMIT = 'ip_minute_limit';

    public const IP_DAILY_LIMIT = 'ip_daily_limit';

    public const GLOBAL_LIMIT = 'global_limit';

    public const SEND_FAILED = 'send_failed';

    public const EXPIRED = 'expired';

    public const TOO_MANY_ATTEMPTS = 'too_many_attempts';

    public const WRONG_CODE = 'wrong_code';

    public function __construct(
        public readonly string $reason,
        public readonly int $secondsLeft = 0,
        public readonly int $minutesLeft = 0,
        public readonly int $attemptsLeft = 0,
    ) {
        parent::__construct($reason);
    }
}
