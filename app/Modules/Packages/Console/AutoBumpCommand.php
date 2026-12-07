<?php

namespace App\Modules\Packages\Console;

use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * M §6.3 — ads:auto-bump daily at features.auto_bump_hour (Tehran). Every
 * ad with an ACTIVE auto_bump entitlement gets bumped_at refreshed — once
 * per Tehran calendar day (M-T14: run twice → one bump) and WITHOUT
 * touching the manual credit ledger.
 */
final class AutoBumpCommand extends Command
{
    protected $signature = 'ads:auto-bump';

    protected $description = 'M: refresh bumped_at for auto_bump entitlements, once per Tehran day';

    public function handle(): int
    {
        $now = TehranClock::now()->utc();
        // the doc runs it daily at features.auto_bump_hour (Tehran); the
        // schedule fires daily, this guard pins the hour (idempotent anyway)
        $hour = (int) Settings::get('features.auto_bump_hour');
        if ((int) $now->setTimezone('Asia/Tehran')->format('G') !== $hour) {
            $this->info('not the auto-bump hour yet');

            return self::SUCCESS;
        }
        $dayStart = $now->copy()->setTimezone('Asia/Tehran')->startOfDay()->setTimezone('UTC');

        $bumped = 0;
        $rows = DB::table('ad_entitlements')->where('kind', 'auto_bump')->where('status', 'active')
            ->whereNotNull('starts_at')->whereIn('ad_id', DB::table('ads')->where('status', 'active')->select('id'))
            ->get();
        foreach ($rows as $ent) {
            $alreadyToday = DB::table('ad_bumps')->where('ad_id', (int) $ent->ad_id)
                ->where('bumped_at', '>=', $dayStart)->exists();
            if ($alreadyToday) {
                continue; // M-T14 idempotence
            }
            $ad = DB::table('ads')->where('id', (int) $ent->ad_id)->first();
            DB::table('ads')->where('id', (int) $ent->ad_id)->update(['bumped_at' => $now]);
            DB::table('ad_bumps')->insert(['ad_id' => (int) $ent->ad_id, 'user_id' => (int) $ad->user_id, 'bumped_at' => $now]);
            $bumped++;
        }
        $this->info("auto-bumped {$bumped} ads");

        return self::SUCCESS;
    }
}
