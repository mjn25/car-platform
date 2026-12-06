<?php

namespace App\Modules\Ads\Console;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Console\Command;

/**
 * E §10 — hourly. Counts the manual-review pending ads older than 48
 * hours for the admin dashboard (C §10.0 card). Read-only, idempotent.
 */
final class PendingSlaReportCommand extends Command
{
    protected $signature = 'ads:pending-sla-report';

    protected $description = 'Count the manual pending_review ads older than 48 hours (the dashboard SLA card)';

    public function handle(): int
    {
        $count = Ad::query()
            ->where('status', Ad::STATUS_PENDING_REVIEW)
            ->where('review_mode', 'manual')
            ->where('pending_since', '<=', TehranClock::now()->utc()->subHours(48))
            ->count();

        $this->info("ads:pending-sla-report: {$count} manual review(s) older than 48 hours.");

        return self::SUCCESS;
    }
}
