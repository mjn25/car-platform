<?php

// A §۵: module A config keys. Every env key used here must exist in
// .env.example with a dummy value (EnvContract rule, AGENTS §11).

return [

    // Retention — read from here until the Settings registry (S1) exists (A §۴.۴/§۵.۶).
    'retention' => [
        'audit_months' => (int) env('AUDIT_RETENTION_MONTHS', 24),
    ],
];
