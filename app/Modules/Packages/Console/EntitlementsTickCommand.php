<?php

namespace App\Modules\Packages\Console;

use App\Modules\Packages\Support\EntitlementService;
use Illuminate\Console\Command;

/** M §12 — entitlements:tick every 5 minutes: scheduled→active, paused/ended transitions. */
final class EntitlementsTickCommand extends Command
{
    protected $signature = 'entitlements:tick';

    protected $description = 'M: advance ad entitlement statuses';

    public function handle(EntitlementService $entitlements): int
    {
        $changed = $entitlements->tick();
        $this->info("entitlements changed: {$changed}");

        return self::SUCCESS;
    }
}
