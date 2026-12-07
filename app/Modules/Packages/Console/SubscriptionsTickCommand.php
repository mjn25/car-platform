<?php

namespace App\Modules\Packages\Console;

use App\Modules\Packages\Support\SubscriptionLifecycle;
use Illuminate\Console\Command;

/** M §12 — subscriptions:tick hourly: grace/ended + the PLAN_ENDED demotion (M-T19). */
final class SubscriptionsTickCommand extends Command
{
    protected $signature = 'subscriptions:tick';

    protected $description = 'M: advance subscription grace/ended states and demote over-ceiling ads';

    public function handle(SubscriptionLifecycle $lifecycle): int
    {
        $changed = $lifecycle->tick();
        $this->info("subscriptions changed: {$changed}");

        return self::SUCCESS;
    }
}
