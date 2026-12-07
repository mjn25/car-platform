<?php

// Module N — STATS_PEPPER lives in .env (32 random bytes, separate from
// APP_KEY and OTP_PEPPER). Without it a deterministic fallback is used so
// tests and local runs work; production MUST set it (the env check warns).
return [
    'pepper' => env('STATS_PEPPER', ''),
];
