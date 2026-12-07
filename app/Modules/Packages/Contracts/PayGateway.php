<?php

namespace App\Modules\Packages\Contracts;

/**
 * M §6.1.4 — the gateway seam. The real gateway (e.g. the Shaparak-registered ones) arrive once
 * e-Namad is live; until then a fake implementation serves tests and local runs.
 * The RIAL conversion (x10) belongs INSIDE an implementation, never in the
 * stored data (M-T11: the DB keeps toman only).
 */
interface PayGateway
{
    /** @return array{authority: string, redirect_url: string} */
    public function initiate(object $order): array;

    /** Server-side verify — the ONLY accepted proof of payment (M §6.1.5). */
    public function verify(string $authority, int $amountToman): GatewayVerify;

    /** Inquiry for the reconcile job (M-T09). */
    public function inquiry(object $order): GatewayVerify;
}
