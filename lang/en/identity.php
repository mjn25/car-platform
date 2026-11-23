<?php

/**
 * B §4: English fallback messages of the identity module
 * (primary user-facing text is Persian in lang/fa/identity.php).
 */
return [
    'otp_sms' => "Your login code: :code\nNever share this code with anyone.",

    'otp_errors' => [
        'invalid_phone' => 'Invalid mobile number. Example: 09123456789',
        'invalid_code' => 'The code must be exactly 6 digits.',
        'locked' => 'Too many attempts; please try again in :minutes minutes.',
        'cooldown' => 'Please try again in :seconds seconds.',
        'phone_hourly_limit' => 'Too many requests; please try again in a few minutes.',
        'ip_minute_limit' => 'Too many requests; please try again in a few minutes.',
        'ip_daily_limit' => 'Too many requests; please try again tomorrow.',
        'global_limit' => 'The service is temporarily unavailable; please try again shortly.',
        'send_failed' => 'The SMS could not be sent; please try again.',
        'expired' => 'The code has expired; request a new one.',
        'too_many_attempts' => 'Too many attempts; request a new code.',
        'wrong_code' => 'Wrong code. :attempts_left attempts remaining.',
    ],

    'flow' => [
        'resend_needed' => 'Please enter your mobile number first.',
        'phone_verified' => 'Your number is verified; registration continues in the next step.',
        'deleted_support' => 'Automatic re-registration is not possible for this number; please contact support.',
        'welcome_back' => 'Welcome back.',
        'logged_out' => 'You have been logged out.',
    ],

    'registration' => [
        'version_changed' => 'The terms have been updated; please complete the fresh form.',
        'create_failed' => 'Registration failed; please try again.',
        'welcome' => 'Your registration is complete; welcome.',
        'types' => [
            'personal' => 'Personal',
            'showroom' => 'Showroom',
            'dealership' => 'Taxi',
            'broker' => 'Broker',
        ],
    ],
];
