<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\TehranClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * M §3.2/§4 — read helpers over the plan catalog: features of a plan, the
 * brand→tier mapping with the tier_1 default (M-T05 warns the owner via a
 * log entry until panel C grows a dedicated screen), and sample prices.
 */
final class PlanCatalog
{
    public static function trialPlanId(): int
    {
        $plan = DB::table('plans')->where('code', 'showroom_trial')->where('is_active', true)->first();
        if ($plan === null) {
            throw new RuntimeException('The showroom_trial plan is missing — run the M seed migration.');
        }

        return (int) $plan->id;
    }

    /** @return array<string, mixed> [featureKey => decoded json value] */
    public static function features(int $planId): array
    {
        return DB::table('plan_features')->where('plan_id', $planId)
            ->pluck('value', 'feature_key')
            ->map(static fn ($raw): mixed => json_decode((string) $raw, true))
            ->all();
    }

    /** @return list<object> the active subscription-family plans, sorted */
    public static function subscriptionPlans(): array
    {
        return DB::table('plans')->where('family', 'subscription')->where('is_active', true)
            ->orderBy('sort')->get()->all();
    }

    /** @return list<object> the active ad-pack plans, sorted */
    public static function adPackPlans(): array
    {
        return DB::table('plans')->where('family', 'ad_pack')->where('is_active', true)
            ->orderBy('sort')->get()->all();
    }

    public static function tierForBrand(int $brandId): int
    {
        $mapped = DB::table('brand_tier_map')->where('brand_id', $brandId)->value('tier_id');
        if ($mapped !== null) {
            return (int) $mapped;
        }

        // M-T05: an unmapped brand sells at the default tier; the owner is warned
        Log::warning('brand.tier.unmapped', ['brand_id' => $brandId]);

        $default = DB::table('brand_tiers')->where('code', 'tier_1')->value('id');
        if ($default === null) {
            throw new RuntimeException('The brand tiers are missing — run the M seed migration.');
        }

        return (int) $default;
    }

    /** The price of a plan at a tier (null tier = subscription), in toman. */
    public static function priceOf(int $planId, ?int $tierId): ?int
    {
        $today = TehranClock::now()->utc()->toDateString();
        $query = DB::table('plan_prices')->where('plan_id', $planId)
            ->where('valid_from', '<=', $today)
            ->orderByDesc('valid_from');
        if ($tierId === null) {
            $query->whereNull('tier_id');
        } else {
            $query->where(function ($q) use ($tierId): void {
                $q->where('tier_id', $tierId)->orWhereNull('tier_id');
            });
        }

        $price = $query->first();

        return $price !== null ? (int) $price->amount_toman : null;
    }
}
