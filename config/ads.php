<?php

return [
    // E §۳: the concrete ModerationGate (module F) when it exists — fully
    // qualified class name. Empty = NullModerationGate in local/testing ONLY;
    // any other environment without a gate refuses to boot (E-T50).
    'moderation_gate' => env('AD_MODERATION_GATE'),
];
