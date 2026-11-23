<?php

namespace App\Modules\Identity\Support\Sms;

/**
 * SMS transport contract (B §6.B1 step 5). The service passes the final
 * message text; implementations decide transport. Failures throw
 * SmsDeliveryException.
 */
interface SmsDriver
{
    /** @throws SmsDeliveryException */
    public function send(string $phone, string $message): void;

    /** Short channel name recorded in the otp.sent audit meta. */
    public function name(): string;
}
