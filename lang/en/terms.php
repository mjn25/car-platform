<?php

/**
 * A §6: English fallback messages of the terms/privacy service
 * (primary user-facing text is Persian in lang/fa/terms.php).
 */
return [
    'errors' => [
        'invalid_type' => 'The terms document type must be either "terms" or "privacy".',
        'not_draft' => 'A published or retired document cannot be published again.',
        'immutable' => 'A published document can no longer be edited; create a new version.',
        'effective_in_past' => 'The effective date cannot be in the past.',
        'owner_required' => 'Publishing terms is allowed for the owner only.',
        'missing_current' => 'No current version exists for this document type.',
    ],
];
