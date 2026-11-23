<?php

/**
 * C §6: Persian messages of the admin module.
 */
return [
    'locked' => 'به‌دلیل تلاش‌های مکرر، تا :minutes دقیقه دیگر امکان ورود نیست.',
    'invalid_credentials' => 'ایمیل یا رمز اشتباه است.',
    'logged_out' => 'از داشبورد خارج شدید.',
    'pending_expired' => 'مدت تأیید دومرحله‌ای تمام شد؛ دوباره وارد شوید.',

    '2fa' => [
        'setup_title' => 'ثبت احراز دومرحله‌ای (2FA)',
        'setup_intro' => 'برای ورود به داشبورد، احراز دومرحله‌ای اجباری است. این راز را در اپلیکیشن احرازگر (مثل Google Authenticator یا Aegis) وارد کنید:',
        'code_label' => 'کد ۶ رقمی از اپلیکیشن',
        'challenge_title' => 'تأیید دومرحله‌ای',
        'challenge_intro' => 'کد ۶ رقمی اپلیکیشن یا یکی از کدهای بازیابی را وارد کنید.',
        'recovery_label' => 'کد بازیابی (اختیاری)',
        'invalid_code' => 'کد صحت‌سنجی درست نیست.',
        'recovery_title' => 'کدهای بازیابی (یک‌بار نمایش)',
        'recovery_note' => 'این کدها فقط همین یک بار نمایش داده می‌شوند؛ هر کد یک‌بارمصرف است و در جای امن نگه دارید.',
    ],

    'password' => [
        'title' => 'تغییر رمز',
        'current_label' => 'رمز فعلی',
        'new_label' => 'رمز جدید',
        'too_short' => 'رمز باید حداقل :min نویسه باشد.',
        'common' => 'این رمز رایج و ناامن است.',
        'current_wrong' => 'رمز فعلی درست نیست.',
        'mismatch' => 'تکرار رمز جدید مطابقت ندارد.',
        'changed' => 'رمز تغییر کرد؛ برای همه نشست‌ها خارج شده‌اید. دوباره وارد شوید.',
        'must_change_notice' => 'برای ادامه باید رمز خود را تغییر دهید.',
    ],

    'home' => [
        'title' => 'داشبورد مدیریتی',
        'welcome' => 'خوش آمدید، :name',
        'note' => 'صفحات مدیریتی در اسلایس‌های بعدی اضافه می‌شوند.',
    ],

    'roles' => [
        'owner' => 'مالک',
        'ad_manager' => 'مدیر آگهی',
        'support' => 'پشتیبان',
        'blogger' => 'وبلاگ‌نویس',
        'observer' => 'ناظر',
    ],

    'owner' => [
        'description' => 'C §6.1: ایجاد اولین مالک داشبورد (ایمیل + رمز تعاملی)',
        'prompt_email' => 'ایمیل مالک',
        'prompt_password' => 'رمز مالک (حداقل :min نویسه؛ رمزهای رایج پذیرفته نمی‌شود)',
        'prompt_confirm' => 'تکرار رمز',
        'invalid_email' => 'ایمیل معتبر نیست.',
        'email_taken' => 'این ایمیل قبلاً ثبت شده است.',
        'role_missing' => 'نقش مالک یافت نشد — مهاجرت‌ها را اجرا کنید (php artisan migrate).',
        'default_name' => 'مالک',
        'created' => 'مالک ساخته شد: :email',
        'enrollment_note' => 'در اولین ورود، ثبت احراز دومرحله‌ای (2FA) اجباری است.',
    ],

    'logged_out_button' => 'خروج',

    // C §10.16 (C15): my account
    'account' => [
        'title' => 'حساب من',
        'sessions_title' => 'نشست‌های فعال',
        'session_column_id' => 'شناسه نشست',
        'session_column_ip' => 'IP',
        'session_column_created' => 'زمان ایجاد',
        'session_column_activity' => 'آخرین فعالیت',
        'current_session' => 'نشست فعلی',
        'no_sessions' => 'نشست فعالی وجود ندارد.',
        'others_logout_button' => 'خروج از سایر نشست‌ها',
        'others_logged_out' => 'از همه نشست‌های دیگر خارج شدید.',
        'recovery_title' => 'کدهای بازیابی',
        'recovery_intro' => 'با تأیید مجدد (رمز فعلی)، ۸ کد بازیابی جدید ساخته می‌شود و کدهای قبلی بی‌اعتبار خواهند شد.',
        'reauth_label' => 'رمز فعلی (تأیید مجدد)',
        'reauth_required' => 'برای این عملیات، تأیید مجدد تازه لازم است؛ رمز فعلی را وارد کنید.',
        'recovery_regenerate_button' => 'تولید مجدد کدهای بازیابی',
        'history_title' => 'تاریخچه ورود من',
        'no_history' => 'ورودی ثبت‌شده‌ای نیست.',
    ],

    // C §10.15 (C14): admin management (owner only)
    'management' => [
        'title' => 'مدیریت ادمین‌ها',
        'create_title' => 'افزودن ادمین جدید',
        'created_title' => 'ادمین ساخته شد',
        'temp_password_note' => 'رمز موقت فقط همین یک بار نمایش داده می‌شود؛ برای ادمین ارسال کنید. در اولین ورود باید رمز را عوض کند.',
        'created_for' => 'ادمین «:name» با ایمیل :email ساخته شد.',
        'column_name' => 'نام',
        'column_email' => 'ایمیل',
        'column_role' => 'نقش',
        'column_status' => 'وضعیت',
        'column_2fa' => 'احراز دومرحله‌ای',
        'column_last_login' => 'آخرین ورود',
        'column_sessions' => 'نشست‌های فعال',
        'column_actions' => 'اقدام‌ها',
        'status_active' => 'فعال',
        'status_disabled' => 'غیرفعال',
        '2fa_on' => 'ثبت‌شده',
        '2fa_off' => 'ثبت‌نشده',
        'reason_label' => 'دلیل (حداقل ۱۰ نویسه)',
        'role_button' => 'تغییر نقش',
        'disable_button' => 'غیرفعال‌سازی',
        'enable_button' => 'فعال‌سازی',
        '2fa_reset_button' => 'ریست 2FA',
        'logout_sessions_button' => 'خروج از همه نشست‌ها',
        'store_button' => 'ساخت ادمین',
        'reason_required' => 'برای این عملیات، دلیل اجباری است (حداقل ۱۰ نویسه).',
        'self_change_forbidden' => 'مالک نمی‌تواند نقش خودش را تغییر دهد.',
        'self_disable_forbidden' => 'مالک نمی‌تواند خودش را غیرفعال کند.',
        'last_owner_protected' => 'همیشه حداقل یک مالک فعال باید باقی بماند.',
        'unknown_role' => 'نقش انتخاب‌شده معتبر نیست.',
        'role_unchanged' => 'نقش تغییری نکرد.',
        'role_changed' => 'نقش ادمین تغییر کرد.',
        'disabled' => 'ادمین غیرفعال شد و همه نشست‌هایش حذف شد.',
        'enabled' => 'ادمین فعال شد.',
        'two_factor_reset' => 'احراز دومرحله‌ای این ادمین ریست شد؛ در ورود بعدی ثبت مجدد اجباری است.',
        'sessions_destroyed' => 'همه نشست‌های این ادمین حذف شد.',
    ],
];
