<?php

namespace App\Modules\Stats\Console;

use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** N §11 — stats:purge-dedupe hourly: the dedupe ledger older than stats.dedupe_retention_hours goes, in batches. */
final class PurgeDedupeCommand extends Command
{
    protected $signature = 'stats:purge-dedupe';

    protected $description = 'N: purge old ad_stat_dedupe rows (idempotent, batched)';

    public function handle(): int
    {
        $hours = max(24, (int) Settings::get('stats.dedupe_retention_hours'));
        $cutoff = now('UTC')->subHours($hours);
        $total = 0;
        do {
            $ids = DB::table('ad_stat_dedupe')->where('created_at', '<', $cutoff)->limit(5000)->pluck('id')->all();
            if ($ids === []) {
                break;
            }
            DB::table('ad_stat_dedupe')->whereIn('id', $ids)->delete();
            $total += count($ids);
        } while (true);

        $this->info("purged {$total} dedupe rows");

        return self::SUCCESS;
    }
}
