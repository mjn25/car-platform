<?php

namespace App\Modules\Packages\Contracts;

/**
 * The result of a gateway verify/inquiry. ref_id is the gateway's own
 * tracking id — never a card number.
 */
final class GatewayVerify
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?int $refId = null,
        public readonly ?int $amountToman = null,
        public readonly string $reason = '',
    ) {}
}
