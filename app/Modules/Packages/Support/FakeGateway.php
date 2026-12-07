<?php

namespace App\Modules\Packages\Support;

use App\Modules\Packages\Contracts\GatewayVerify;
use App\Modules\Packages\Contracts\PayGateway;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The local/testing gateway. The outcome is steered per request through the
 * static stage (tests) or config('packages.fake_gateway.outcome'). The
 * RIAL×10 conversion happens HERE ONLY and the verify compares toman back
 * (M-T11).
 */
final class FakeGateway implements PayGateway
{
    /** outcome: ok | mismatch | decline — set by tests between requests. */
    public static string $outcome = 'ok';

    public function initiate(object $order): array
    {
        $authority = 'FAKE-'.strtoupper(bin2hex(random_bytes(8)));

        return ['authority' => $authority, 'redirect_url' => '/pay/fake-gateway?authority='.$authority];
    }

    public function verify(string $authority, int $amountToman): GatewayVerify
    {
        $outcome = (string) (config('packages.fake_gateway.outcome') ?: self::$outcome);

        return match ($outcome) {
            'ok' => new GatewayVerify(true, random_int(100000, 999999), $amountToman * 10),
            'mismatch' => new GatewayVerify(true, random_int(100000, 999999), max(1, $amountToman - 1000)),
            'decline' => new GatewayVerify(false, reason: 'declined'),
            default => throw new RuntimeException("Unknown fake gateway outcome [{$outcome}]."),
        };
    }

    public function inquiry(object $order): GatewayVerify
    {
        $payment = DB::table('payments')->where('order_id', (int) $order->id)
            ->whereIn('status', ['initiated', 'verified'])->orderByDesc('id')->first();
        if ($payment === null) {
            return new GatewayVerify(false, reason: 'no_payment');
        }

        return $this->verify((string) $payment->authority, (int) $order->total_toman);
    }
}
