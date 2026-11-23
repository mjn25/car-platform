<?php

namespace Tests\Support;

use App\Modules\Identity\Support\Sms\SmsDeliveryException;
use App\Modules\Identity\Support\Sms\SmsDriver;

/**
 * Fake SMS driver for feature tests: captures messages or simulates failure.
 */
final class FakeSmsDriver implements SmsDriver
{
    /** @var list<array{phone: string, message: string}> */
    public array $sent = [];

    public bool $shouldFail = false;

    public function send(string $phone, string $message): void
    {
        if ($this->shouldFail) {
            throw new SmsDeliveryException('simulated sms failure');
        }

        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    public function name(): string
    {
        return 'fake';
    }

    public function lastCode(): ?string
    {
        if ($this->sent === []) {
            return null;
        }

        preg_match('/\b(\d{6})\b/', $this->sent[count($this->sent) - 1]['message'], $m);

        return $m[1] ?? null;
    }
}
