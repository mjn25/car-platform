<?php

/**
 * B §4: Persian messages of the identity module (OTP for now).
 */
return [
    'otp_sms' => "کد ورود شما: :code\nاین کد را به هیچ‌کس ندهید.",

    'otp_errors' => [
        'invalid_phone' => 'شماره موبایل معتبر نیست. مثال: 09123456789',
        'invalid_code' => 'کد ورودی باید ۶ رقم باشد.',
        'locked' => 'به‌دلیل تلاش‌های مکرر، تا :minutes دقیقه دیگر امکان درخواست نیست.',
        'cooldown' => ':seconds ثانیه دیگر دوباره تلاش کنید.',
        'phone_hourly_limit' => 'درخواست‌های زیادی دریافت شد؛ چند دقیقه بعد دوباره تلاش کنید.',
        'ip_minute_limit' => 'درخواست‌های زیادی دریافت شد؛ چند دقیقه بعد دوباره تلاش کنید.',
        'ip_daily_limit' => 'درخواست‌های زیادی دریافت شد؛ فردا دوباره تلاش کنید.',
        'global_limit' => 'سرویس موقتاً در دسترس نیست؛ چند دقیقه بعد تلاش کنید.',
        'send_failed' => 'ارسال پیامک ممکن نشد؛ دوباره تلاش کنید.',
        'expired' => 'کد منقضی شده است؛ کد جدید بگیرید.',
        'too_many_attempts' => 'تعداد تلاش‌ها تمام شد؛ کد جدید بگیرید.',
        'wrong_code' => 'کد اشتباه است. :attempts_left تلاش باقی مانده.',
    ],

    'flow' => [
        'resend_needed' => 'برای ادامه ابتدا شماره موبایل را وارد کنید.',
        'phone_verified' => 'شماره شما تأیید شد؛ تکمیل ثبت‌نام در گام بعدی انجام می‌شود.',
        'deleted_support' => 'برای این شماره امکان ثبت‌نام خودکار وجود ندارد؛ با پشتیبانی تماس بگیرید.',
        'welcome_back' => 'خوش آمدید.',
        'logged_out' => 'از حساب خارج شدید.',
    ],

    'account' => [
        // B §6.B5.8: generic message — the internal reason is not shown (open question 6)
        'inactive' => 'حساب شما در حال حاضر فعال نیست؛ برای پیگیری با پشتیبانی تماس بگیرید.',
        'others_logged_out' => 'از همه دستگاه‌های دیگر خارج شدید.',
    ],

    'profile' => [
        'updated' => 'پروفایل به‌روزرسانی شد.',
    ],

    'registration' => [
        'version_changed' => 'شرایط استفاده به‌روزشده است؛ لطفاً فرم جدید را تکمیل کنید.',
        'create_failed' => 'ثبت‌نام انجام نشد؛ لطفاً دوباره تلاش کنید.',
        'welcome' => 'ثبت‌نام شما کامل شد؛ خوش آمدید.',
        // B §6.B1: description of each type, shown on the form [legal/assumption: wording]
        'types' => [
            'personal' => ['label' => 'شخصی', 'desc' => 'فروش خودروی شخصی خودم'],
            'showroom' => ['label' => 'نمایشگاه', 'desc' => 'نمایشگاه خودرو با آدرس مشخص'],
            'dealership' => ['label' => 'نمایندگی', 'desc' => 'نمایندگی رسمی یک برند'],
            'broker' => ['label' => 'واسطه', 'desc' => 'فعالیت واسطه‌گری خودرو'],
        ],
        'type_mismatch_warning' => 'اعلام نوع نادرست می‌تواند به تعلیق حساب منجر شود.',
    ],

    // DS-04 §19 — the profile color palette names
    'profile_bg' => [
        'invalid' => 'رنگ انتخابی معتبر نیست.',
        'blue' => 'آبی',
        'green' => 'سبز',
        'red' => 'سرخ',
        'orange' => 'نارنجی',
        'purple' => 'بنفش',
        'teal' => 'فیروزه‌ای',
        'yellow' => 'زرد',
        'navy' => 'سرمه‌ای',
        'gold' => 'طلایی',
        'black' => 'مشکی',
        'white' => 'سفید',
    ],
];
