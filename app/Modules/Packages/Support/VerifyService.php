<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Packages\Contracts\PayGateway;
use Illuminate\Support\Facades\DB;

/**
 * M §6.1.5–§6.1.9 — the callback core. The gateway is ALWAYS verified
 * server-side (M-T06); a repeated callback returns the previous result and
 * builds nothing twice (M-T08); an amount mismatch fails loudly
 * (payment.verify_mismatch, M-T07/M-T26); success in ONE transaction marks
 * the payment verified, the order paid, grants the entitlements, issues
 * the sequential invoice and (for subscriptions) starts/renews the plan
 * with the monthly bump credit.
 */
final class VerifyService
{
    public function __construct(
        private readonly PayGateway $gateway,
        private readonly EntitlementService $entitlements,
        private readonly SubscriptionLifecycle $subscriptions,
    ) {}

    /** @return array{status: string, order_id: int} */
    public function handleCallback(string $gatewayName, string $authority): array
    {
        $payment = DB::table('payments')->where('authority', $authority)->first();
        if ($payment === null) {
            return ['status' => 'unknown', 'order_id' => 0];
        }
        $order = DB::table('orders')->where('id', (int) $payment->order_id)->first();
        if ($order === null) {
            return ['status' => 'unknown', 'order_id' => 0];
        }

        if ((string) $order->status === 'paid' || (string) $payment->status === 'verified') {
            return ['status' => 'paid', 'order_id' => (int) $order->id]; // M-T08: replay
        }

        $verify = $this->gateway->verify($authority, (int) $order->total_toman);

        if (! $verify->ok) {
            DB::transaction(function () use ($payment, $order): void {
                DB::table('payments')->where('id', (int) $payment->id)->update(['status' => 'failed']);
                DB::table('orders')->where('id', (int) $order->id)->update(['status' => 'failed']);
            });
            AuditLogger::record('order.failed', meta: ['order_id' => (int) $order->id, 'reason' => 'gateway_declined']);

            return ['status' => 'failed', 'order_id' => (int) $order->id];
        }

        // M-T07: the amount the gateway confirmed must equal the order's toman
        if ($verify->amountToman !== null && (int) $verify->amountToman !== (int) $order->total_toman * 10) {
            DB::table('payments')->where('id', (int) $payment->id)->update(['status' => 'failed']);
            DB::table('orders')->where('id', (int) $order->id)->update(['status' => 'failed']);
            AuditLogger::record('payment.verify_mismatch', meta: ['order_id' => (int) $order->id, 'gateway' => $gatewayName]);

            return ['status' => 'mismatch', 'order_id' => (int) $order->id];
        }

        return $this->complete((int) $order->id, (string) $payment->gateway, (string) $payment->authority, (string) $payment->id, $verify);
    }

    /** M-T09 — the reconcile path: complete a missed payment by inquiry. */
    /** @return array{status: string, order_id: int} */
    public function reconcile(object $order): array
    {
        $verify = $this->gateway->inquiry($order);
        if ($verify->ok && ($verify->amountToman === null || (int) $verify->amountToman === (int) $order->total_toman * 10)) {
            $payment = DB::table('payments')->where('order_id', (int) $order->id)->orderByDesc('id')->first();

            return $this->complete((int) $order->id, (string) $payment->gateway, (string) $payment->authority, (string) $payment->id, $verify);
        }
        DB::table('orders')->where('id', (int) $order->id)->update(['status' => 'failed']);
        AuditLogger::record('order.failed', meta: ['order_id' => (int) $order->id, 'reason' => 'reconcile_failed']);

        return ['status' => 'failed', 'order_id' => (int) $order->id];
    }

    /** @return array{status: string, order_id: int} */
    private function complete(int $orderId, string $gateway, string $authority, string $paymentId, object $verify): array
    {
        DB::transaction(function () use ($orderId, $paymentId, $verify): void {
            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();
            if ($order === null || (string) $order->status === 'paid') {
                return; // a concurrent callback won — M-T08
            }

            DB::table('payments')->where('id', (int) $paymentId)->update([
                'status' => 'verified',
                'verified_at' => now()->utc(),
                'raw_response' => json_encode(['ref_id' => $verify->refId, 'amount_toman' => $verify->amountToman], JSON_UNESCAPED_UNICODE),
            ]);
            DB::table('orders')->where('id', $orderId)->update(['status' => 'paid', 'paid_at' => now()->utc()]);
            AuditLogger::record('order.paid', meta: ['order_id' => $orderId, 'total_toman' => (int) $order->total_toman, 'ref_id' => (int) ($verify->refId ?? 0)]);

            $items = DB::table('order_items')->where('order_id', $orderId)->get();
            foreach ($items as $item) {
                $plan = DB::table('plans')->where('id', (int) $item->plan_id)->first();
                $snapshot = json_decode((string) $item->features_snapshot, true) ?? [];
                if ((string) $plan->family === 'subscription') {
                    $this->subscriptions->startOrRenew((int) $order->user_id, (int) $plan->id, $orderId);
                } elseif ($item->ad_id !== null) {
                    $this->entitlements->grantFromSnapshot((int) $item->ad_id, $orderId, $snapshot);
                }
            }
            $this->issueInvoice($orderId);
        });

        return ['status' => 'paid', 'order_id' => $orderId];
    }

    private function issueInvoice(int $orderId): void
    {
        $exists = DB::table('invoices')->where('order_id', $orderId)->exists();
        if ($exists) {
            return;
        }
        $max = (int) (DB::table('invoices')->max('number') ?? 0);
        DB::table('invoices')->insert([
            'order_id' => $orderId,
            'number' => $max + 1,
            'issued_at' => now()->utc(),
            'pdf_path' => null,
        ]);
    }
}
