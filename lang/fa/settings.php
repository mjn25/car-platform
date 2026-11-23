<?php

/**
 * A §4: Persian labels and descriptions of the settings registry keys
 * (presentation/documentation layer only). Key logic lives in
 * SettingRegistry.
 */
return [
    'keys' => [
        // ---- OTP و ورود (B) ----
        'otp.expire_seconds' => [
            'label' => 'مهلت اعتبار کد یک‌بارمصرف',
            'description' => 'طول زمانی که کد OTP پس از ارسال معتبر می‌ماند.',
        ],
        'otp.resend_cooldown_seconds' => [
            'label' => 'فاصله مجاز ارسال مجدد کد',
            'description' => 'حداقل فاصله بین دو ارسال متوالی کد برای یک شماره.',
        ],
        'otp.max_attempts_per_code' => [
            'label' => 'حداکثر تلاش برای هر کد',
            'description' => 'پس از این تعداد پاسخ اشتباه، کد باطل می‌شود.',
        ],
        'otp.max_send_per_phone_per_hour' => [
            'label' => 'سقف ارسال ساعتانه هر شماره',
            'description' => 'حداکثر تعداد کد ارسال‌شده به یک شماره در یک ساعت.',
        ],
        'otp.max_send_per_ip_per_minute' => [
            'label' => 'سقف ارسال هر IP در دقیقه',
            'description' => 'مقابله با ارسال انبوه از یک آدرس IP.',
        ],
        'otp.max_send_per_ip_per_day' => [
            'label' => 'سقف ارسال هر IP در روز',
            'description' => 'حداکثر تعداد کد برای هر IP در یک روز تقویمی تهران.',
        ],
        'otp.global_max_send_per_hour' => [
            'label' => 'سقف کل پیامک در ساعت',
            'description' => 'سقف سراسری برای مقابله با سوءاستفاده هزینه‌ای.',
        ],
        'otp.phone_fail_lock_threshold' => [
            'label' => 'آستانه قفل شماره پس از خطا',
            'description' => 'تعداد خطای تأیید در ساعت که به قفل شماره می‌انجامد.',
        ],
        'otp.phone_lock_minutes' => [
            'label' => 'مدت قفل شماره',
            'description' => 'مدت بسته‌بودن یک شماره پس از عبور از آستانه خطا.',
        ],
        'otp.ip_fail_lock_threshold' => [
            'label' => 'آستانه قفل IP پس از خطا',
            'description' => 'تعداد خطای تأیید در ساعت که به قفل IP می‌انجامد.',
        ],
        'otp.ip_lock_minutes' => [
            'label' => 'مدت قفل IP',
            'description' => 'مدت بسته‌بودن یک IP پس از عبور از آستانه خطا.',
        ],
        'auth.session_days' => [
            'label' => 'طول عمر نشست (روز)',
            'description' => 'انقضای نشست کاربر با تمدید فعالیت.',
        ],

        // ---- آگهی (E) ----
        'ads.active_days' => [
            'label' => 'مدت فعال‌بودن آگهی (روز)',
            'description' => 'پس از این مدت آگهی منقضی می‌شود.',
            'effect' => 'روی آگهی‌های جدید اعمال می‌شود؛ مهلت آگهی‌های فعالِ موجود گذشته‌نگر تغییر نمی‌کند.',
        ],
        'ads.draft_ttl_days' => [
            'label' => 'مدت نگهداری پیش‌نویس (روز)',
            'description' => 'پیش‌نویس‌های قدیمی‌تر از این مدت پاک می‌شوند.',
        ],
        'ads.min_images' => [
            'label' => 'حداقل تعداد تصویر',
            'description' => 'حداقل تصویر لازم برای ارسال آگهی.',
        ],
        'ads.max_images' => [
            'label' => 'حداکثر تعداد تصویر',
            'description' => 'حداکثر تصویر مجاز برای هر آگهی.',
        ],
        'ads.image.max_mb' => [
            'label' => 'حداکثر حجم هر تصویر (مگابایت)',
            'description' => 'سقف حجم فایل تصویر آپلودی.',
        ],
        'ads.image.max_pixels' => [
            'label' => 'حداکثر مجموع پیکسل‌های تصویر',
            'description' => 'سقف ابعاد برای مقابله با بمب پیکسل.',
        ],
        'ads.image.min_width' => [
            'label' => 'حداقل عرض تصویر',
            'description' => 'عرض کمینه تصویر پذیرفته‌شده.',
        ],
        'ads.image.min_height' => [
            'label' => 'حداقل ارتفاع تصویر',
            'description' => 'ارتفاع کمینه تصویر پذیرفته‌شده.',
        ],
        'ads.image.max_output_width' => [
            'label' => 'حداکثر عرض خروجی',
            'description' => 'بازاندازه‌گیری تصاویر بزرگ‌تر تا این عرض.',
        ],
        'ads.image.webp_quality' => [
            'label' => 'کیفیت خروجی WebP',
            'description' => 'کیفیت بازرمزگذاری تصاویر.',
        ],
        'ads.description.min_chars' => [
            'label' => 'حداقل نویسه‌های توضیحات',
            'description' => 'کمینه طول متن توضیحات آگهی.',
        ],
        'ads.description.max_chars' => [
            'label' => 'حداکثر نویسه‌های توضیحات',
            'description' => 'بیشینه طول متن توضیحات آگهی.',
        ],
        'ads.price.min' => [
            'label' => 'حداقل قیمت مجاز (تومان)',
            'description' => 'کمینه قیمت آگهی؛ ۰ یعنی بدون حداقل.',
        ],
        'ads.price.max' => [
            'label' => 'حداکثر قیمت مجاز (تومان)',
            'description' => 'بیشینه قیمت آگهی.',
        ],
        'ads.mileage.max' => [
            'label' => 'حداکثر کارکرد مجاز (کیلومتر)',
            'description' => 'بیشینه کارکرد پذیرفته‌شده در فرم.',
        ],
        'ads.moderation_mode' => [
            'label' => 'حالت بررسی آگهی',
            'description' => 'خودکار سپس دستی، یا فقط دستی.',
        ],
        'ads.auto_review_max_minutes' => [
            'label' => 'حداکثر انتظار در صف خودکار (دقیقه)',
            'description' => 'پس از این مدت آگهی به صف دستی منتقل می‌شود.',
        ],
        'ads.bump.per_ad_per_day' => [
            'label' => 'سقف نردبان روزانه هر آگهی',
            'description' => 'حداکثر دفعات نردبان برای یک آگهی در روز تهران.',
        ],
        'ads.bump.per_user_per_day' => [
            'label' => 'سقف نردبان روزانه هر کاربر',
            'description' => 'حداکثر دفعات نردبان برای یک کاربر در روز تهران.',
        ],
        'ads.renew.window_days' => [
            'label' => 'پنجره تمدید پیش از انقضا (روز)',
            'description' => 'فاصله‌ای تا انقضا که تمدید مجاز است؛ ۰ یعنی هر زمان.',
        ],
        'ads.renew.max_times' => [
            'label' => 'حداکثر دفعات تمدید',
            'description' => '۰ یعنی نامحدود.',
        ],

        // ---- نگهداری (L) ----
        'retention.user_view_months' => [
            'label' => 'نمایش آگهی غیرفعال در پنل کاربر (ماه)',
            'description' => 'مدتی که آگهی غیرفعال در پنل کاربر دیده می‌شود.',
        ],
        'retention.server_months' => [
            'label' => 'نگهداری سایر داده‌های کاربر روی سرور (ماه)',
            'description' => 'شامل پیام‌ها و داده‌های حساب؛ حذف نهایی کاربر فقط پس از حذف نهایی آگهی‌هایش.',
        ],
        'retention.ads_server_months' => [
            'label' => 'نگهداری آگهی روی سرور (ماه)',
            'description' => 'مدت نگهداری رکورد، تصاویر و آمار آگهی پیش از حذف نهایی.',
        ],
        'retention.personal_image_days' => [
            'label' => 'پاک‌سازی تصاویر کاربر شخصی (روز)',
            'description' => 'حذف فیزیکی تصاویر آگهی غیرفعال کاربر شخصی.',
        ],
        'retention.audit_months' => [
            'label' => 'نگهداری لاگ حسابرسی (ماه)',
            'description' => 'مگر در موارد قانونی با legal hold.',
        ],
        'retention.otp_hours' => [
            'label' => 'نگهداری ردیف‌های OTP (ساعت)',
            'description' => 'حذف ردیف‌های قدیمی جدول OTP.',
        ],

        // ---- پرداخت و رتبه (M/H) ----
        'payments.enabled' => [
            'label' => 'فعال‌سازی پرداخت',
            'description' => 'تا ثبت اینماد خاموش بماند؛ تغییر نیازمند تأیید دومِ مالک.',
        ],
        'rank.weight.package' => [
            'label' => 'وزن پکیج در رتبه‌بندی',
            'description' => 'تا پولی‌شدن صفر می‌ماند.',
        ],
        'rank.weight.verified' => [
            'label' => 'وزن تأییدشده‌بودن در رتبه‌بندی',
            'description' => 'طبق سند H.',
        ],
        'rank.weight.freshness_halflife_hours' => [
            'label' => 'نصف‌عمر تازگی آگهی (ساعت)',
            'description' => 'طبق سند H.',
        ],

        // ---- محدودیت نوع کاربر (F؛ مقدار اولیه) ----
        'limits.daily.personal' => [
            'label' => 'سقف ثبت روزانه کاربر شخصی',
            'description' => 'حداکثر آگهی ثبت‌شده در روز تقویمی تهران.',
        ],
        'limits.daily.showroom' => [
            'label' => 'سقف ثبت روزانه نمایشگاه',
            'description' => 'حداکثر آگهی ثبت‌شده در روز تقویمی تهران.',
        ],
        'limits.daily.dealership' => [
            'label' => 'سقف ثبت روزانه نمایندگی',
            'description' => 'حداکثر آگهی ثبت‌شده در روز تقویمی تهران.',
        ],
        'limits.daily.broker' => [
            'label' => 'سقف ثبت روزانه واسطه',
            'description' => 'حداکثر آگهی ثبت‌شده در روز تقویمی تهران.',
        ],
        'limits.active.personal' => [
            'label' => 'سقف آگهی فعال کاربر شخصی',
            'description' => 'حداکثر آگهی هم‌زمان فعال.',
        ],
        'limits.active.showroom' => [
            'label' => 'سقف آگهی فعال نمایشگاه',
            'description' => 'حداکثر آگهی هم‌زمان فعال.',
        ],
        'limits.active.dealership' => [
            'label' => 'سقف آگهی فعال نمایندگی',
            'description' => 'حداکثر آگهی هم‌زمان فعال.',
        ],
        'limits.active.broker' => [
            'label' => 'سقف آگهی فعال واسطه',
            'description' => 'حداکثر آگهی هم‌زمان فعال.',
        ],
        'limits.min_interval_seconds.personal' => [
            'label' => 'حداقل فاصله ثبت آگهی کاربر شخصی (ثانیه)',
            'description' => '۰ یعنی بدون فاصله اجباری؛ در سند F نهایی می‌شود.',
        ],
        'limits.min_interval_seconds.showroom' => [
            'label' => 'حداقل فاصله ثبت آگهی نمایشگاه (ثانیه)',
            'description' => '۰ یعنی بدون فاصله اجباری؛ در سند F نهایی می‌شود.',
        ],
        'limits.min_interval_seconds.dealership' => [
            'label' => 'حداقل فاصله ثبت آگهی نمایندگی (ثانیه)',
            'description' => '۰ یعنی بدون فاصله اجباری؛ در سند F نهایی می‌شود.',
        ],
        'limits.min_interval_seconds.broker' => [
            'label' => 'حداقل فاصله ثبت آگهی واسطه (ثانیه)',
            'description' => '۰ یعنی بدون فاصله اجباری؛ در سند F نهایی می‌شود.',
        ],
    ],

    'errors' => [
        'unknown_key' => 'کلید تنظیم «:key» در رجیستری ثبت نشده است.',
        'below_min' => 'مقدار «:key» کمتر از حداقل مجاز (:min) است.',
        'above_max' => 'مقدار «:key» بیشتر از حداکثر مجاز (:max) است.',
        'invalid_type' => 'مقدار «:key» با نوع تعریف‌شده (:type) سازگار نیست.',
        'invalid_enum' => 'مقدار «:key» باید یکی از مقادیر مجاز باشد: :values.',
        'reason_required' => 'دلیل تغییر تنظیم الزامی است (حداقل ۱۰ نویسه).',
        'second_confirm_required' => 'تغییر «:key» نیازمند تأیید دوم است.',
        'owner_required' => 'فقط مالک مجاز به تغییر «:key» است.',
    ],

    'groups' => [
        'otp' => 'پیامک یک‌بارمصرف (OTP)',
        'auth' => 'نشست کاربران',
        'ads' => 'آگهی‌ها',
        'retention' => 'نگهداری داده',
        'payments' => 'پرداخت‌ها',
        'rank' => 'رتبه‌بندی',
        'limits' => 'سقف‌ها به‌تفکیک نوع کاربر',
        'admin' => 'داشبورد مدیریتی',
    ],
];
