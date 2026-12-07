<?php

return [
    // برای HMAC شماره در لاگ‌ها. در production الزامی است.
    'phone_pepper' => env('PHONE_PEPPER', ''),

    // برای HMAC کد OTP (B §4.3)؛ مستقل از APP_KEY، ۳۲ بایت تصادفی. در production الزامی است.
    'otp_pepper' => env('OTP_PEPPER', ''),

    'csp' => [
        'enabled' => (bool) env('CSP_ENABLED', false),
        'policy' => "default-src 'self'; img-src 'self' data:; style-src 'self'; "
            ."script-src 'self'; font-src 'self'; base-uri 'self'; "
            ."form-action 'self'; frame-ancestors 'none'",
    ],

    // الگوهای Request::is() برای مسیرهای خصوصی
    'private_paths' => [
        'login', 'auth/*', 'register/*', 'account/*',
        'panel', 'panel/*', 'showroom', 'showroom/*', 'admin', 'admin/*', 'terms/accept',
    ],
];
