<?php

namespace App\Modules\Identity\Support\Sms;

use App\Modules\Core\Support\Phone;
use Illuminate\Support\Facades\Log;

/**
 * Local-only SMS driver: writes the message (including the code) to the
 * application log. The application must never run in production with this
 * driver (B §6.B1); it exists so development/testing needs no SMS provider.
 */
final class LogSmsDriver implements SmsDriver
{
    public function send(string $phone, string $message): void
    {
        if (app()->environment('production')) {
            throw new SmsDeliveryException('LogSmsDriver must not be used in production.');
        }

        Log::info('OTP SMS (log driver)', [
            'phone_masked' => Phone::mask($phone),
            'message' => $message,
        ]);
    }

    public function name(): string
    {
        return 'log';
    }
}
