<?php

// Module M configuration. The REAL gateway binds through PAYMENT_GATEWAY
// env on the host; in local/testing the fake serves and its outcome is
// steerable (tests stage ok|mismatch|decline between requests).
return [
    'gateway' => env('PAYMENT_GATEWAY', 'fake'),

    'fake_gateway' => [
        'outcome' => env('FAKE_GATEWAY_OUTCOME', 'ok'),
    ],
];
