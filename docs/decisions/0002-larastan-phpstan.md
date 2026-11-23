# 0002: ابزار تحلیل استاتیک (Larastan / PHPStan)

- پکیج: `nunomaduro/larastan` (+ `phpstan/phpstan` به‌عنوان وابستگی آن) — منبع رسمی: packagist.org/packages/nunomaduro/larastan و github.com/nunomaduro/Larastan.
- دلیل: AGENTS.md بخش ۴ (فاز ۴ — راستی‌آزمایی) اجرای `./vendor/bin/phpstan analyse` را برای هر استوری الزامی می‌کند، ولی این ابزار در مخزن نصب نبود. Larastan برای شناخت Eloquent/فاسادهای لاراول روی PHPStan سوار می‌شود.
- دامنه: فقط dev-dependency. سطح تحلیل: ۶ (فایل `phpstan.neon.dist`)، مسیرهای `app` و `database`. افزایش سطح بعداً با تصمیم جدا.
- جایگزین ردشده: PHPStan خام (بدون پسوند لاراول) — ردیابی نوع مدل‌ها و فاسادها را از دست می‌دهد؛ یا بدون تحلیل استاتیک — ناقض تعریف انجام (DoD).
- وضعیت تأیید: مالک در پاسخ «بله ادامه» (۲۰۲۶-۱۱-۲۳) پیشنهاد شماره ۵ گزارش فاز ۱ را تأیید کرد.
