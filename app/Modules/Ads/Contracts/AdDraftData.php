<?php

namespace App\Modules\Ads\Contracts;

/**
 * E §7.2: content violation input — a flat snapshot of the text fields the
 * moderation gate (module F) inspects. Module E never depends on F.
 */
final class AdDraftData
{
    public function __construct(
        public readonly string $description,
        public readonly string $title,
        public readonly string $brandNameFa,
        public readonly string $modelNameFa,
    ) {}
}
