<?php

namespace App\Modules\Packages\Support;

use Illuminate\Support\Facades\DB;

/** M §7.3 — the user's orders with their items and invoice numbers (M-T25: caller-scoped). */
final class OrderQuery
{
    /** @return list<object> */
    public static function forUser(object $user): array
    {
        $rows = DB::table('orders')->where('user_id', (int) $user->id)
            ->orderByDesc('id')->limit(50)->get();

        return $rows->map(static function (object $order): object {
            $order->items = DB::table('order_items')->where('order_id', (int) $order->id)->get();
            $order->invoice_number = DB::table('invoices')->where('order_id', (int) $order->id)->value('number');

            return $order;
        })->all();
    }
}
