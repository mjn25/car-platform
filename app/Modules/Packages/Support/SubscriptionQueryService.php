<?php

namespace App\Modules\Packages\Support;

use App\Modules\Core\Support\TehranClock;
use App\Modules\Packages\Contracts\SubscriptionQuery;
use Illuminate\Support\Facades\DB;

/**
 * M §7.3 — read side of subscriptions. A subscription is "current" while
 * active OR in its grace window (grace keeps the ceilings until the tick
 * ends it).
 */
final class SubscriptionQueryService implements SubscriptionQuery
{
    public function current(object $user): ?object
    {
        $now = TehranClock::now()->utc();

        return DB::table('subscriptions')
            ->where('user_id', (int) $user->id)
            ->whereIn('status', ['active', 'grace'])
            ->where('starts_at', '<=', $now)
            ->where(function ($query) use ($now): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', $now);
            })
            ->orderByDesc('id')
            ->first();
    }
}
