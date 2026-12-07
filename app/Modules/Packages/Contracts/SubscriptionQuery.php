<?php

namespace App\Modules\Packages\Contracts;

/**
 * M §7.3 — read side for J/C: the user's current subscription (active or
 * grace), or null when none.
 */
interface SubscriptionQuery
{
    public function current(object $user): ?object;
}
