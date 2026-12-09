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

    // DS-08 §21 — the user auth surfaces (login, OTP verify, register, status, re-acceptance)
    'auth' => [
        'login_title' => 'ورود / ثبت‌نام',
        'login_heading' => 'ورود یا ساخت حساب',
        'login_intro' => 'برای ورود یا ساخت حساب، شماره موبایل خود را وارد کنید.',
        'phone_label' => 'شماره موبایل',
        'phone_submit' => 'دریافت کد تأیید',

        'otp_title' => 'تأیید کد',
        'otp_heading' => 'تأیید کد پیامک‌شده',
        'otp_sent_to' => 'کد ۶ رقمی به شماره :phone ارسال شد.',
        'code_label' => 'کد تأیید',
        'code_submit' => 'تأیید و ادامه',
        'otp_edit_number' => 'ویرایش شماره یا دریافت کد جدید',

        'register_title' => 'تکمیل ثبت‌نام',
        'register_heading' => 'تکمیل ثبت‌نام',
        'register_intro' => 'شماره موبایل شما تأیید شده است. اطلاعات حساب را تکمیل کنید.',
        'name_label' => 'نام و نام خانوادگی (اختیاری — فقط برای حساب شخصی)',
        'type_label' => 'نوع حساب',
        'city_label' => 'شناسه شهر (الزامی برای کسب‌وکار؛ اختیاری برای شخصی)',
        'business_fieldset' => 'اطلاعات کسب‌وکار — برای نمایشگاه، نمایندگی و واسطه',
        'business_name_label' => 'نام کسب‌وکار',
        'address_label' => 'آدرس (الزامی برای نمایشگاه و نمایندگی)',
        'terms_list_intro' => 'نسخه‌های جاری شرایط:',
        'version_of' => 'نسخه :version',
        'accept_terms_label' => 'شرایط استفاده را می‌پذیرم.',
        'accept_privacy_label' => 'سیاست حریم خصوصی را می‌پذیرم.',
        'register_submit' => 'ثبت‌نام',

        'status_title' => 'وضعیت حساب',
        'banned_heading' => 'دسترسی این حساب مسدود شده است.',
        'suspended_heading' => 'حساب شما موقتاً به حالت تعلیق درآمده است.',
        'reason_label' => 'دلیل ثبت‌شده: :reason',
        'support_line' => 'برای پیگیری با پشتیبانی تماس بگیرید.',

        'accept_title' => 'به‌روزرسانی شرایط استفاده',
        'accept_heading' => 'به‌روزرسانی شرایط استفاده',
        'accept_intro' => 'نسخه جدیدی از شرایط منتشر شده است؛ برای ادامه باید نسخه جدید را بپذیرید.',
        'accept_checkbox' => 'شرایط به‌روزشده را خواندم و می‌پذیرم.',
        'accept_submit' => 'تأیید پذیرش',
        'logout_submit' => 'خروج از حساب',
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
