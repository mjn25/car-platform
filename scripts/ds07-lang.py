#!/usr/bin/env python3
# DS-07: the admin lang additions (login/2fa extras, password extras,
# audit jalali label, admin ads extras, and the new orders section)
import pathlib

p = pathlib.Path('lang/fa/admin.php')
s = p.read_text(encoding='utf-8')

s = s.replace("    '2fa' => [\n", """    'login' => [
        'title' => 'ورود داشبورد',
        'heading' => 'ورود به داشبورد مدیریتی',
        'email' => 'ایمیل',
        'password' => 'رمز',
        'submit' => 'ورود',
    ],

    '2fa' => [
        'confirm_button' => 'تأیید',
        'setup_confirm_button' => 'تأیید و فعال‌سازی',
        'secret_label' => 'راز (کد دستی):',
        'otpauth_label' => 'نشانی otpauth:',
        'dashboard_link' => 'رفتن به داشبورد',
""", 1)

s = s.replace("    'password' => [\n", """    'password' => [
        'confirm_label' => 'تکرار رمز جدید',
        'save_button' => 'ذخیره',
""", 1)

s = s.replace("    'audit' => [\n", """    'audit' => [
        'jalali' => 'شمسی',
""", 1)

s = s.replace("    'ads' => [\n", """    'ads' => [
        'user_id' => 'شناسه کاربر',
        'views' => 'بازدید آگهی',
        'view_phone' => 'مشاهده شماره',
        'show_in_results' => 'نمایش در نتایج',
        'claimed_you' => 'شما',
""", 1)

s = s.replace("\n];", """    'orders' => [
        'title' => 'سفارش‌ها',
        'heading' => 'سفارش‌ها و بازپرداخت',
        'empty' => 'سفارشی ثبت نشده است.',
        'order_label' => 'سفارش',
        'user_label' => 'کاربر',
        'invoice_label' => 'فاکتور',
        'total_label' => 'جمع',
        'toman' => 'تومان',
        'reauth_placeholder' => 'گذرواژهٔ فعلی (Re-auth)',
        'reason_placeholder' => 'دلیل بازپرداخت (الزامی)',
        'refund_button' => 'علامت بازپرداخت',
        'status_created' => 'ایجادشده',
        'status_pending_payment' => 'در انتظار پرداخت',
        'status_paid' => 'پرداخت‌شده',
        'status_failed' => 'ناموفق',
        'status_expired' => 'منقضی',
        'status_cancelled' => 'لغوشده',
        'status_refunded' => 'بازپرداخت‌شده',
    ],
];""", 1)

p.write_text(s, encoding='utf-8')
print('admin.php patched')
