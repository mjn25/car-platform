<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * M §6.4 — there is NO automatic refund path. The OWNER marks an order
 * refunded (Re-auth + reason) and the money moves OUTSIDE the system; the
 * entitlements end immediately and the event is critical (M-T24).
 */
final class RefundService
{
    public function markRefunded(int $orderId, object $admin, string $reason): void
    {
        if (trim($reason) === '') {
            abort(422, __('packages.admin.reason_required'));
        }
        DB::transaction(function () use ($orderId, $reason): void {
            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();
            if ($order === null) {
                abort(404);
            }
            if ((string) $order->status !== 'paid') {
                abort(422, __('packages.admin.refund_paid_only'));
            }
            DB::table('orders')->where('id', $orderId)->update(['status' => 'refunded']);
            DB::table('ad_entitlements')->where('source_order_id', $orderId)
                ->where('status', '!=', 'ended')->update(['status' => 'ended', 'ends_at' => now()->utc()]);
            AuditLogger::record('refund.marked', meta: ['order_id' => $orderId, 'reason' => $reason]);
        });
    }
}
