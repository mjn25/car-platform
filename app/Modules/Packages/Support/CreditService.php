<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Support\Facades\DB;

/**
 * M §5 — the append-only bump credit ledger. The balance is the LAST row's
 * balance_after; spending locks inside a transaction so concurrent bumps
 * cannot double-spend (M-T21: every change is one append-only row).
 */
final class CreditService
{
    public static function balance(int $userId): int
    {
        return (int) (DB::table('credit_ledger')->where('user_id', $userId)
            ->orderByDesc('id')->value('balance_after') ?? 0);
    }

    public static function append(int $userId, int $delta, string $reason, ?string $refType = null, ?int $refId = null, ?object $now = null): int
    {
        return DB::transaction(function () use ($userId, $delta, $reason, $refType, $refId, $now): int {
            $balance = self::balance($userId);
            $next = max(0, $balance + $delta);
            if ($delta > 0) {
                $next = min($next, (int) Settings::get('billing.bump_credit_max')); // the accumulation cap (M §4.2)
            }
            DB::table('credit_ledger')->insert([
                'user_id' => $userId,
                'kind' => 'bump',
                'delta' => $next - $balance,
                'balance_after' => $next,
                'reason' => $reason,
                'ref_type' => $refType,
                'ref_id' => $refId,
                'created_at' => $now ?? now()->utc(),
            ]);

            return $next;
        });
    }

    /** M-T22: not enough credit → false, nothing appended. */
    public static function spend(int $userId, int $amount = 1, ?string $refType = null, ?int $refId = null): bool
    {
        return DB::transaction(function () use ($userId, $amount, $refType, $refId): bool {
            $last = DB::table('credit_ledger')->where('user_id', $userId)->orderByDesc('id')->lockForUpdate()->first();
            $balance = (int) ($last->balance_after ?? 0);
            if ($balance < $amount) {
                return false;
            }
            DB::table('credit_ledger')->insert([
                'user_id' => $userId,
                'kind' => 'bump',
                'delta' => -$amount,
                'balance_after' => $balance - $amount,
                'reason' => 'use',
                'ref_type' => $refType,
                'ref_id' => $refId,
                'created_at' => now()->utc(),
            ]);

            return true;
        });
    }
}
