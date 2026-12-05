<?php

namespace App\Modules\Ads\Events;

/**
 * E §8.1 step 8 (S5): the owner changed the pictures of a PUBLISHED ad and
 * it went back to review. The fields are NAMES only — never values
 * (AGENTS §10: no ad content in payloads or logs).
 */
final class AdEdited
{
    /**
     * @param  list<string>  $fields
     */
    public function __construct(
        public readonly int $adId,
        public readonly array $fields,
    ) {}
}
