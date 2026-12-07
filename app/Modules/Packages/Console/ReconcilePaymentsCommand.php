<?php

namespace App\Modules\Packages\Console;

use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Support\VerifyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * M §6.1.9 — payments:reconcile every 10 minutes: pending_payment orders
 * older than billing.order_expire_minutes are inquired at the gateway;
 * paid-but-missed ones complete (M-T09) and the rest expire.
 */
final class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'M: match stale pending_payment orders at the gateway';

    public function handle(VerifyService $verify): int
    {
        $cutoffMinutes = max(5, (int) Settings::get('billing.order_expire_minutes'));
        $cutoff = now()->utc()->subMinutes($cutoffMinutes);
        $stale = DB::table('orders')->where('status', 'pending_payment')
            ->where('created_at', '<', $cutoff)->get();

        foreach ($stale as $order) {
            $result = $verify->reconcile($order);
            if ($result['status'] !== 'paid') {
                DB::table('orders')->where('id', (int) $order->id)->update(['status' => 'expired']);
                AuditLogger::record('order.expired', meta: ['order_id' => (int) $order->id]);
            }
            $this->line("order {$order->id}: {$result['status']}");
        }

        return self::SUCCESS;
    }
}
