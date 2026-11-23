<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Contracts\AdCounter;
use App\Modules\Ads\Models\Ad;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * E §3: the counter F uses for its limits — no direct table reads by F.
 */
final class AdCounterService implements AdCounter
{
    public function submittedSince(object $user, CarbonInterface $since): int
    {
        return (int) DB::table('ads')
            ->where('user_id', (int) $user->id)
            ->whereNotNull('submitted_at')
            ->where('submitted_at', '>=', $since)
            ->count();
    }

    public function activeCount(object $user): int
    {
        return (int) DB::table('ads')
            ->where('user_id', (int) $user->id)
            ->where('status', Ad::STATUS_ACTIVE)
            ->whereNull('deleted_at')
            ->count();
    }

    public function lastSubmittedAt(object $user): ?CarbonInterface
    {
        $value = DB::table('ads')
            ->where('user_id', (int) $user->id)
            ->whereNotNull('submitted_at')
            ->orderByDesc('submitted_at')
            ->value('submitted_at');

        return $value !== null ? Carbon::parse($value) : null;
    }
}
