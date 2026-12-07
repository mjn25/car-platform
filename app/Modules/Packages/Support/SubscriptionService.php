<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\TehranClock;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * M §4.3 — the free phase: every business user carries the showroom_trial
 * subscription. ensureTrial is idempotent (M-T18); it also seeds the
 * trial's monthly bump credit into the append-only ledger once.
 */
final class SubscriptionService
{
    public function ensureTrial(object $user): void
    {
        if ((string) $user->type === 'personal') {
            return; // personal users have no subscription in the free phase
        }

        $exists = DB::table('subscriptions')
            ->where('user_id', (int) $user->id)
            ->whereIn('status', ['active', 'grace'])
            ->exists();
        if ($exists) {
            return;
        }

        $trialId = PlanCatalog::trialPlanId();
        $now = TehranClock::now()->utc();

        DB::transaction(function () use ($user, $trialId, $now): void {
            DB::table('subscriptions')->insert([
                'user_id' => (int) $user->id,
                'plan_id' => $trialId,
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => $now->copy()->addDays(30), // the trial duration rides the plan row [ASSUMPTION: 30 days]
                'source_order_id' => null,
            ]);
            $this->grantMonthlyCredit((int) $user->id, $trialId, $now);
        });
    }

    /** plan_monthly ledger entry — append-only (M-T21). */
    private function grantMonthlyCredit(int $userId, int $planId, CarbonInterface $now): void
    {
        $count = (int) (PlanCatalog::features($planId)['manual_bump_per_month']['count'] ?? 0);
        if ($count <= 0) {
            return;
        }
        $balance = (int) (DB::table('credit_ledger')->where('user_id', $userId)->orderByDesc('id')->value('balance_after') ?? 0);
        DB::table('credit_ledger')->insert([
            'user_id' => $userId,
            'kind' => 'bump',
            'delta' => $count,
            'balance_after' => $balance + $count,
            'reason' => 'plan_monthly',
            'ref_type' => 'plan',
            'ref_id' => $planId,
            'created_at' => $now,
        ]);
    }
}
