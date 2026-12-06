<?php

namespace App\Modules\Ads\Console;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * E §10: every 10 minutes — ACTIVE ads past `expires_at` lapse to expired
 * (T6) with `ended_at = expires_at`. Batch cap 500; EVERY row lives in its
 * own transaction with the status re-checked under the lock, so the run is
 * idempotent and a concurrent decision by an admin is never overwritten
 * (the E-T55 pattern of the moderation job).
 */
final class AdExpireCommand extends Command
{
    protected $signature = 'ads:expire';

    protected $description = 'Expire the ACTIVE ads past expires_at (T6) — 500 per run';

    public function handle(): int
    {
        $now = now('UTC');
        $ids = Ad::query()->public()
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->limit(500)
            ->pluck('id');

        $expired = 0;
        foreach ($ids as $id) {
            $expired += DB::transaction(function () use ($id, $now): int {
                $locked = Ad::query()->lockForUpdate()->findOrFail((int) $id);
                if ((string) $locked->status !== Ad::STATUS_ACTIVE
                    || $locked->expires_at === null
                    || $locked->expires_at->gt($now)) {
                    return 0; // decided elsewhere between the select and the lock
                }

                $fresh = AdStateMachine::transition($locked, Ad::STATUS_EXPIRED, 'system', null, 'EXPIRE');
                AdStateMachine::dispatchEvents($fresh, Ad::STATUS_ACTIVE, Ad::STATUS_EXPIRED, 'system', null, 'EXPIRE');

                return 1;
            }, 3);
        }

        $this->info("ads:expire expired {$expired} ad(s).");

        return self::SUCCESS;
    }
}
