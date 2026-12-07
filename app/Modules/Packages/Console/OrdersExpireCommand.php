<?php

namespace App\Modules\Packages\Console;

use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * M §12 — orders:expire every 10 minutes: created/pending_payment orders
 * older than billing.order_expire_minutes with no payment at all expire.
 */
final class OrdersExpireCommand extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'M: expire stale unpaid orders';

    public function handle(): int
    {
        $minutes = max(5, (int) Settings::get('billing.order_expire_minutes'));
        $cutoff = now()->utc()->subMinutes($minutes);
        $count = DB::table('orders')->whereIn('status', ['created', 'pending_payment'])
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(function ($q): void {
                $q->select('id')->from('payments')->whereColumn('payments.order_id', 'orders.id')->where('status', 'initiated');
            })
            ->update(['status' => 'expired']);
        if ($count > 0) {
            $this->info("expired {$count} orders");
        }

        return self::SUCCESS;
    }
}
