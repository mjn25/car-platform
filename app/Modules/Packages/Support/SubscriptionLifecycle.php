<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use App\Modules\Identity\Support\UserMessageService;
use App\Modules\Packages\Contracts\LimitResolver;
use Illuminate\Support\Facades\DB;

/**
 * M §6.2/§4.2 — subscription lifecycle: startOrRenew on a paid order
 * (one active subscription per user, a new start from the payment date
 * [ASSUMPTION §4.2: no proration]) with the monthly bump credit into the
 * append-only ledger, and the hourly tick: ends_at → grace
 * (billing.grace_days) → ended, then the over-ceiling ads expire
 * (PLAN_ENDED, oldest published first) with an inbox message (M-T19).
 */
final class SubscriptionLifecycle
{
    public function startOrRenew(int $userId, int $planId, int $orderId): void
    {
        $now = TehranClock::now()->utc();
        $plan = DB::table('plans')->where('id', $planId)->first();
        $days = max(1, (int) ($plan->duration_days ?? 30));

        DB::transaction(function () use ($userId, $planId, $orderId, $plan, $days, $now): void {
            DB::table('subscriptions')->where('user_id', $userId)
                ->whereIn('status', ['active', 'grace'])->update(['status' => 'ended', 'ends_at' => $now]);
            $id = DB::table('subscriptions')->insertGetId([
                'user_id' => $userId,
                'plan_id' => $planId,
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => $now->copy()->addDays($days),
                'source_order_id' => $orderId,
            ]);
            AuditLogger::record('subscription.started', meta: ['subscription_id' => $id, 'plan_code' => (string) $plan->code]);
            $this->grantMonthlyCredit($userId, $planId, $now);
        });
    }

    private function grantMonthlyCredit(int $userId, int $planId, object $now): void
    {
        $count = (int) (PlanCatalog::features($planId)['manual_bump_per_month']['count'] ?? 0);
        if ($count <= 0) {
            return;
        }
        CreditService::append($userId, $count, 'plan_monthly', 'plan', $planId, $now);
    }

    /** M §12 — subscriptions:tick hourly. */
    public function tick(): int
    {
        $now = TehranClock::now()->utc();
        $graceDays = max(0, (int) Settings::get('billing.grace_days'));
        $changed = 0;

        foreach (DB::table('subscriptions')->where('status', 'active')->where('ends_at', '<=', $now)->get() as $sub) {
            if ($graceDays > 0) {
                DB::table('subscriptions')->where('id', (int) $sub->id)->update(['status' => 'grace']);
            } else {
                $this->end((int) $sub->id, (int) $sub->user_id, 'expired');
            }
            $changed++;
        }

        foreach (DB::table('subscriptions')->where('status', 'grace')->get() as $sub) {
            if ($now->greaterThan($sub->ends_at->copy()->addDays($graceDays))) {
                $this->end((int) $sub->id, (int) $sub->user_id, 'grace_over');
                $changed++;
            }
        }

        return $changed;
    }

    private function end(int $id, int $userId, string $reason): void
    {
        DB::table('subscriptions')->where('id', $id)->update(['status' => 'ended']);
        AuditLogger::record('subscription.ended', meta: ['subscription_id' => $id, 'reason' => $reason]);
        $this->demoteAds($userId);
    }

    /** M-T19: the over-ceiling ads expire (PLAN_ENDED), oldest published first — never deleted. */
    private function demoteAds(int $userId): void
    {
        $user = DB::table('users')->where('id', $userId)->first();
        if ($user === null) {
            return;
        }
        $limits = app(LimitResolver::class)->forUser($user);
        $active = DB::table('ads')->where('user_id', $userId)->where('status', 'active')
            ->whereNull('deleted_at')->orderBy('first_published_at')->get();
        $excess = $active->count() - $limits->maxActiveAds;
        if ($excess <= 0) {
            return;
        }
        $now = TehranClock::now()->utc();
        foreach ($active->take($excess) as $ad) {
            DB::table('ads')->where('id', (int) $ad->id)->update(['status' => 'expired']);
            // E §4: the history is append-only and carries the rule code
            DB::table('ad_status_history')->insert([
                'ad_id' => (int) $ad->id,
                'from_status' => (string) $ad->status,
                'to_status' => 'expired',
                'actor_type' => 'system',
                'actor_id' => null,
                'rule_code' => 'PLAN_ENDED',
                'reason_public' => __('packages.plan_ended_public'),
                'reason_internal' => 'PLAN_ENDED: subscription ended, over the plan ceiling',
                'created_at' => $now,
            ]);
            UserMessageService::send(
                (int) $userId,
                null,
                (int) $ad->id,
                'plan_ended',
                __('packages.plan_ended_ad', ['title' => (string) $ad->title]),
            );
        }
    }
}
