<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Contracts\PayGateway;
use Illuminate\Support\Facades\DB;

/**
 * M §6.1.2/§6.2/§3.2 — order creation. The amount is copied from
 * plan_prices at creation time (M-T01: later price edits never touch an
 * existing order) and is NEVER accepted from the browser (M-T02). VAT is
 * added server-side; the same idempotency_key returns the SAME order
 * (M-T04); with payments disabled nothing is created (M-T03).
 */
final class OrderService
{
    public function __construct(private readonly PayGateway $gateway) {}

    public function createAdPackOrder(object $user, object $ad, string $planCode, ?string $idempotencyKey = null): object
    {
        $plan = DB::table('plans')->where('code', $planCode)->where('family', 'ad_pack')->where('is_active', true)->first();
        if ($plan === null) {
            abort(404);
        }

        $tierId = PlanCatalog::tierForBrand((int) $ad->brand_id);
        $unit = PlanCatalog::priceOf((int) $plan->id, $tierId) ?? 0;

        return $this->persist($user, $plan, $unit, (int) $ad->id, $tierId, $idempotencyKey);
    }

    public function createSubscriptionOrder(object $user, string $planCode, ?string $idempotencyKey = null): object
    {
        $plan = DB::table('plans')->where('code', $planCode)->where('family', 'subscription')->where('is_active', true)->first();
        if ($plan === null) {
            abort(404);
        }

        $unit = PlanCatalog::priceOf((int) $plan->id, null) ?? 0;

        return $this->persist($user, $plan, $unit, null, null, $idempotencyKey);
    }

    /** pending_payment — the gateway token step (M §6.1.4). */
    /** @return array{authority: string, redirect_url: string} */
    public function sendToGateway(object $order): array
    {
        $init = $this->gateway->initiate($order);
        DB::table('payments')->insert([
            'order_id' => (int) $order->id,
            'gateway' => 'fake',
            'authority' => $init['authority'],
            'amount_toman' => (int) $order->total_toman,
            'status' => 'initiated',
            'raw_response' => null,
            'verified_at' => null,
            'created_at' => now()->utc(),
        ]);
        DB::table('orders')->where('id', (int) $order->id)->update(['status' => 'pending_payment']);

        return $init;
    }

    private function persist(object $user, object $plan, int $unit, ?int $adId, ?int $tierId, ?string $idempotencyKey): object
    {
        if (! (bool) Settings::get('payments.enabled')) {
            throw new PaymentsDisabledException(__('packages.payments_disabled'));
        }

        $key = $idempotencyKey !== null && $idempotencyKey !== ''
            ? $idempotencyKey
            : 'auto-'.bin2hex(random_bytes(12));

        $existing = DB::table('orders')->where('idempotency_key', $key)->first();
        if ($existing !== null) {
            return $existing; // M-T04: the same key → the same order, nothing new
        }

        $features = PlanCatalog::features((int) $plan->id);
        $vatPercent = max(0, (int) Settings::get('billing.vat_percent'));
        $vat = (int) round($unit * $vatPercent / 100);
        $now = now()->utc();

        return DB::transaction(function () use ($user, $plan, $unit, $vat, $adId, $tierId, $features, $key, $now): object {
            $orderId = DB::table('orders')->insertGetId([
                'user_id' => (int) $user->id,
                'status' => 'created',
                'total_toman' => $unit + $vat,
                'vat_toman' => $vat,
                'currency' => 'IRT',
                'idempotency_key' => $key,
                'created_at' => $now,
                'paid_at' => null,
            ]);
            DB::table('order_items')->insert([
                'order_id' => $orderId,
                'plan_id' => (int) $plan->id,
                'ad_id' => $adId,
                'tier_id' => $tierId,
                'unit_price_toman' => $unit,
                'quantity' => 1,
                'features_snapshot' => json_encode($features, JSON_UNESCAPED_UNICODE),
            ]);
            AuditLogger::record('order.created',
                subject: new Subject('user', (int) $user->id),
                meta: ['order_id' => $orderId, 'family' => (string) $plan->family, 'plan_code' => (string) $plan->code, 'total_toman' => $unit + $vat]);

            return (object) ['id' => $orderId, 'total_toman' => $unit + $vat];
        });
    }
}
