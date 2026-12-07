<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Module M §3/§4 — the catalog seed: the three brand tiers, the two package
 * families (3 ad packs + 4 showroom subscriptions) with their feature rows
 * and sample prices. The numbers are the DOC'S SAMPLES — the owner finalizes
 * names/prices from panel C later [ASSUMPTION: tier_2 carries the doc's base
 * price; tier_1 = ×0.8 and tier_3 = ×1.25 as sample spread]. Idempotent:
 * seeding is skipped when a table is already populated.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('brand_tiers')->count() === 0) {
            DB::table('brand_tiers')->insert([
                ['id' => 1, 'code' => 'tier_1', 'name_fa' => 'اقتصادی داخلی'],
                ['id' => 2, 'code' => 'tier_2', 'name_fa' => 'میان‌رده'],
                ['id' => 3, 'code' => 'tier_3', 'name_fa' => 'لوکس و گران'],
            ]);
        }

        if (DB::table('plans')->count() === 0) {
            DB::table('plans')->insert([
                ['id' => 1, 'family' => 'ad_pack', 'code' => 'std', 'name_fa' => 'پکیج استاندارد آگهی', 'duration_days' => null, 'is_active' => true, 'sort' => 1],
                ['id' => 2, 'family' => 'ad_pack', 'code' => 'plus', 'name_fa' => 'پکیج پلاس آگهی', 'duration_days' => null, 'is_active' => true, 'sort' => 2],
                ['id' => 3, 'family' => 'ad_pack', 'code' => 'turbo', 'name_fa' => 'پکیج توربو آگهی', 'duration_days' => null, 'is_active' => true, 'sort' => 3],
                ['id' => 4, 'family' => 'subscription', 'code' => 'showroom_trial', 'name_fa' => 'اشتراک آزمایشی نمایشگاه', 'duration_days' => 30, 'is_active' => true, 'sort' => 10],
                ['id' => 5, 'family' => 'subscription', 'code' => 'showroom_s', 'name_fa' => 'اشتراک پایه نمایشگاه', 'duration_days' => 30, 'is_active' => true, 'sort' => 11],
                ['id' => 6, 'family' => 'subscription', 'code' => 'showroom_m', 'name_fa' => 'اشتراک حرفه‌ای نمایشگاه', 'duration_days' => 30, 'is_active' => true, 'sort' => 12],
                ['id' => 7, 'family' => 'subscription', 'code' => 'showroom_l', 'name_fa' => 'اشتراک سازمانی نمایشگاه', 'duration_days' => 30, 'is_active' => true, 'sort' => 13],
            ]);
        }

        if (DB::table('plan_features')->count() === 0) {
            $rows = [
                // ad packs (§3.1)
                [1, 'days', '{"days":30}'],
                [2, 'days', '{"days":30}'],
                [2, 'auto_bump', '{"per_day":1}'],
                [2, 'green_badge', '{"enabled":true}'],
                [2, 'related', '{"enabled":true}'],
                [3, 'days', '{"days":30}'],
                [3, 'auto_bump', '{"per_day":1}'],
                [3, 'green_badge', '{"enabled":true}'],
                [3, 'related', '{"enabled":true}'],
                [3, 'pin', '{"enabled":true}'],
                [3, 'pin_hours', '{"hours":24}'],
                [3, 'sms_notify_count', '{"count":100}'],
                // showroom subscriptions (§4.1): max active / submits per day / manual bump per month
                [4, 'max_active_ads', '{"count":20}'],
                [4, 'submits_per_day', '{"count":10}'],
                [4, 'manual_bump_per_month', '{"count":100}'],
                [5, 'max_active_ads', '{"count":50}'],
                [5, 'submits_per_day', '{"count":20}'],
                [5, 'manual_bump_per_month', '{"count":300}'],
                [6, 'max_active_ads', '{"count":150}'],
                [6, 'submits_per_day', '{"count":40}'],
                [6, 'manual_bump_per_month', '{"count":1000}'],
                [7, 'max_active_ads', '{"count":400}'],
                [7, 'submits_per_day', '{"count":80}'],
                [7, 'manual_bump_per_month', '{"count":3000}'],
            ];
            foreach ($rows as [$planId, $key, $value]) {
                DB::table('plan_features')->insert(['plan_id' => $planId, 'feature_key' => $key, 'value' => $value]);
            }
        }

        if (DB::table('plan_prices')->count() === 0) {
            $base = [1 => 829000, 2 => 2190000, 3 => 2990000]; // doc §3.1 samples as tier_2
            $rows = [];
            foreach ($base as $planId => $amount) {
                foreach ([1 => 0.8, 2 => 1.0, 3 => 1.25] as $tierId => $factor) {
                    $rows[] = ['plan_id' => $planId, 'tier_id' => $tierId, 'amount_toman' => (int) round($amount * $factor, -2), 'valid_from' => '2025-12-07', 'valid_to' => null];
                }
            }
            DB::table('plan_prices')->insert($rows);
        }
    }

    public function down(): void
    {
        foreach (['plan_prices', 'plan_features', 'plans', 'brand_tier_map', 'brand_tiers'] as $table) {
            DB::table($table)->where('id', '>', 0)->delete();
        }
    }
};
