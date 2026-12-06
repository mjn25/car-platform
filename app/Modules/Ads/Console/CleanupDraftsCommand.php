<?php

namespace App\Modules\Ads\Console;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * E §10 (E-T44) — daily 04:00. A DRAFT older than ads.draft_ttl_days
 * (T13) lapses to deleted: 500 per run, every row in its own transaction
 * with the status re-checked under the lock. The machine sets the
 * retention anchor; the history row keeps the trace.
 */
final class CleanupDraftsCommand extends Command
{
    protected $signature = 'ads:cleanup-drafts';

    protected $description = 'Lapse the drafts older than ads.draft_ttl_days to deleted (T13) — 500 per run';

    public function handle(): int
    {
        $cutoff = TehranClock::now()->utc()->subDays((int) Settings::get('ads.draft_ttl_days'));
        $ids = Ad::query()->where('status', Ad::STATUS_DRAFT)
            ->where('updated_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit(500)
            ->pluck('id');

        $lapsed = 0;
        foreach ($ids as $id) {
            $lapsed += DB::transaction(function () use ($id): int {
                $locked = Ad::query()->lockForUpdate()->findOrFail((int) $id);
                if ((string) $locked->status !== Ad::STATUS_DRAFT) {
                    return 0; // submitted or deleted between the select and the lock
                }

                $fresh = AdStateMachine::transition($locked, Ad::STATUS_DELETED, 'system', null);
                AdStateMachine::dispatchEvents($fresh, Ad::STATUS_DRAFT, Ad::STATUS_DELETED, 'system', null, null);

                return 1;
            }, 3);
        }

        $this->info("ads:cleanup-drafts lapsed {$lapsed} draft(s).");

        return self::SUCCESS;
    }
}
