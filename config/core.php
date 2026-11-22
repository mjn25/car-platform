<?php

// A §۹ / doc 001 §۶: کلیدهای امنیتی و مسیرهای خصوصی.
// هر کلید env باید هم در .env.example و هم در config تعریف شود (EnvContractTest).

return [

    // کلیدهای pepper برای هش‌های HMAC (مقادیر واقعی فقط روی هاست).
    'peppers' => [
        'otp_pepper' => env('OTP_PEPPER', ''),
        'phone_pepper' => env('PHONE_PEPPER', ''),
        'stats_pepper' => env('STATS_PEPPER', ''),
        'ip_hash_pepper' => env('IP_HASH_PEPPER', ''),
    ],

    // کلید عمومی رمزنگاری IP لاگ (sodium sealed box) — کلید خصوصی هرگز روی هاست نیست.
    'audit_ip_public_key' => env('AUDIT_IP_PUBLIC_KEY', ''),

    // پیشوند مسیرهای خصوصی که NoIndexForPrivate برایشان noindex می‌فرستد (A §۹).
    'private_paths' => [
        'panel', 'showroom', 'admin', 'login', 'register',
        'otp', 'account', 'messages', 'terms',
    ],

    // نگهداری — تا ساخت رجیستری Settings در S1 از اینجا خوانده می‌شود (A §۴.۴).
    'retention' => [
        'audit_months' => (int) env('AUDIT_RETENTION_MONTHS', 24),
    ],

    // هدرهای امنیتی پایه — CSP ابتدا Report-Only (A §۱۳ ابهام ۳).
    'security_headers' => [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
    ],

    'csp_report_only' => "default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'",
];
