<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Contracts\LimitResolver;
use App\Modules\Packages\Contracts\SubscriptionQuery;
use App\Modules\Packages\Contracts\UserLimits;

/**
 * M §7.1 — the real resolver. Business users: their active (or grace)
 * subscription's plan features, falling back to the showroom_trial plan
 * (the free-phase default every showroom carries, §4.3). Personal users:
 * the global settings stay the source [ASSUMPTION: the personal ceiling
 * mapping — maxActiveAds=ads.max_active_per_user, maxSubmitPerDay=
 * ads.submits_per_day, maxSimilarSameModelYear=ads.max_active_same_model,
 * manualBumpPerDay=ads.bump.per_user_per_day, minIntervalSeconds=0].
 */
final class PlanLimitResolver implements LimitResolver
{
    public function __construct(private readonly SubscriptionQuery $subscriptions) {}

    public function forUser(object $user): UserLimits
    {
        if ((string) $user->type === 'personal') {
            return $this->fromSettings();
        }

        $planId = $this->currentPlanId($user) ?? PlanCatalog::trialPlanId();

        return $this->fromPlan($planId);
    }

    private function currentPlanId(object $user): ?int
    {
        $subscription = $this->subscriptions->current($user);

        return $subscription !== null ? (int) $subscription->plan_id : null;
    }

    private function fromSettings(): UserLimits
    {
        return new UserLimits(
            maxActiveAds: max(1, (int) Settings::get('ads.max_active_per_user')),
            maxSubmitPerDay: max(1, (int) Settings::get('ads.submits_per_day')),
            minIntervalSeconds: 0,
            maxSimilarSameModelYear: max(1, (int) Settings::get('ads.max_active_same_model')),
            maxSimilarSameModelYearColor: max(1, (int) Settings::get('ads.max_active_same_model')),
            manualBumpPerDay: max(0, (int) Settings::get('ads.bump.per_user_per_day')),
        );
    }

    private function fromPlan(int $planId): UserLimits
    {
        $features = PlanCatalog::features($planId);
        $maxActive = max(1, (int) ($features['max_active_ads']['count'] ?? 20));
        $perMonth = max(0, (int) ($features['manual_bump_per_month']['count'] ?? 0));

        return new UserLimits(
            maxActiveAds: $maxActive,
            maxSubmitPerDay: max(1, (int) ($features['submits_per_day']['count'] ?? 10)),
            minIntervalSeconds: 0,
            // the same-model rule adds nothing beyond the plan's total for business users [ASSUMPTION]
            maxSimilarSameModelYear: $maxActive,
            maxSimilarSameModelYearColor: $maxActive,
            manualBumpPerDay: (int) floor($perMonth / 30), // monthly allowance → daily average [ASSUMPTION]
        );
    }
}
