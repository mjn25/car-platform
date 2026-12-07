<?php

namespace App\Modules\Packages\Contracts;

/**
 * M §7.1 — the ONLY channel through which module F (and panels) reach the
 * plan ceilings: forUser resolves the active subscription's plan features,
 * falls back to the showroom trial plan for a plan-less business user, and
 * to the global settings for a personal user.
 */
interface LimitResolver
{
    public function forUser(object $user): UserLimits;
}
