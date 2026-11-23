# ردیابی استوری‌ها، معیارها و تست‌ها

> طبق QA-plan §۶: در پایان هر اسلایس به‌روزرسانی می‌شود.
> فایل‌های استوری `A-core.stories.md`، `B-identity.stories.md` و `E-ads.stories.md` در بسته سندها موجود نبودند؛ معیار پذیرش این اسلایس‌ها مستقیماً از شناسه‌های تست سندهای فلو استخراج شده است.

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| A §۳.۱ (نرمال‌سازی شماره) | جدول ۳.۱ | A-T18 | ✅ | `tests/Unit/Core/NormalizerTest.php` |
| A §۳ (number) | جداکننده‌ها و رد غیرعددی | A-T19 | ✅ | `tests/Unit/Core/NormalizerTest.php` |
| A §۳ (letters) | ي/ك/ۀ، کشیده، علامت جهت | A-T20 | ✅ | `tests/Unit/Core/NormalizerTest.php` |
| A §۱۱ (معماری) | بدون forceDelete | A-T21 | ✅ | `tests/Architecture/ArchitectureTest.php` |
| A §۱۱ (معماری) | بدون `{!!` در Blade | A-T22 | ✅ | `tests/Architecture/ArchitectureTest.php` |
| A §۱۱ (معماری) | مرز ماژول‌ها | A-T23 | ✅ | `tests/Architecture/ArchitectureTest.php` |
| A §۹ (هدرها) | هدرهای امنیتی + noindex خصوصی | A-T24 | ✅ | `tests/Feature/Core/SecurityHeadersTest.php` |
| A §۵.۷ (مدل) | فقط‌افزودنی بودن AuditLog | A-T07 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| A §۵.۵ (meta) | ممنوع‌ها در meta | A-T08 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| A §۵.۴ (زنجیره) | اتصال prev/row hash | A-T09 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| A §۵.۴ (زنجیره) | کشف دستکاری با audit:verify | A-T10 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| A §۵.۳ (بحرانی) | fail-closed / fallback | A-T11 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| A §۵.۶ (prune) | legal hold + checkpoint | A-T12 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| A §۵.۳ (کاتالوگ) | رویداد خارج از کاتالوگ | A-T13 | ✅ | `tests/Feature/Core/AuditLogTest.php` |
| doc 001 §۶ (env) | هم‌زمانی .env.example و config | — (قرارداد) | ✅ | `tests/Unit/Core/EnvContractTest.php` |
| A §۴.۶ (A-T01) | کلید ثبت‌نشده در set/get رد شود | A-T01 | ✅ | `tests/Feature/Core/SettingsTest.php` |
| A §۴.۶ (A-T02) | رد زیر حداقل / بالای حداکثر / خارج از enum / نوع نادرست | A-T02 | ✅ | `tests/Feature/Core/SettingsTest.php` |
| A §۴.۶ (A-T03) | دلیل تغییر اجباری (≥۱۰ نویسه) | A-T03 | ✅ | `tests/Feature/Core/SettingsTest.php` |
| A §۴.۶ (A-T04) | تراکنش: override + تاریخچه old/new + لاگ settings.changed + پاک‌کردن کش؛ rollback هنگام شکست لاگ بحرانی | A-T04 | ✅ | `tests/Feature/Core/SettingsTest.php` |
| A §۴.۵ (A-T05) | پیش‌فرض رجیستری با نوع درست (int/bool/enum) | A-T05 | ✅ | `tests/Feature/Core/SettingsTest.php` |
| A §۴.۶ (A-T06) | requires_second_confirm: رد بدون تأیید دوم، رد با ادمین غیرمالک، موفق با مالک + نشان sensitive در لاگ | A-T06 | ✅ | `tests/Feature/Core/SettingsTest.php` |
| A §۶.۲.۱/۵ (A-T14) | ویرایش/حذف سند published ممنوع | A-T14 | ✅ | `tests/Feature/Core/TermsTest.php` |
| A §۶.۲.۳ (A-T15) | نسخه جاری = آخرین published با effective_at ≤ الان؛ آینده جاری نیست | A-T15 | ✅ | `tests/Feature/Core/TermsTest.php` |
| A §۶.۲.۲ (A-T16) | body_sha256 درست، حساس به یک نویسه؛ انتشار فقط مالک؛ لاگ terms.published؛ بازنشستن نسخه قبلی | A-T16 | ✅ | `tests/Feature/Core/TermsTest.php` |
| A §۶.۳ (A-T17) | قواعد pendingFor: بدون پذیرش / بدون اجبار / اجبار با نسخه جدید / پذیرش نسخه جدیدتر | A-T17 | ✅ | `tests/Feature/Core/TermsTest.php` |
| A §۶.۲.۶ (seed) | نسخه راهنمای ۰٫۱ برای هر دو نوع، ایدمپوتنت | — (تست seeder) | ✅ | `tests/Feature/Core/TermsTest.php` |
| B §۶.B1 (B-T31) | کد OTP/شماره کامل در audit_logs/پاسخ HTTP/لاگ برنامه نیست؛ تنها استثنا خط LogSmsDriver (با شماره ماسک) — با mutation دستی قرمز اثبات شد | B-T31 | ✅ | `tests/Feature/Identity/PrivacyScanTest.php` |
| B §۹ (B-T32) | هدر noindex/nofollow + no-store برای /login، /auth/*، /register/*، /account/*، /terms/accept | B-T32 | ✅ | `tests/Feature/Core/SecurityHeadersTest.php` |
| B §۵ (rename) | مسیر پذیرش مجدد هم‌تراز جدول مسیرهای سند: GET/POST `/terms/accept` (قبلاً /accept-terms) | B-T27 مجدد | ✅ | `tests/Feature/Identity/AcceptTermsFlowTest.php` |

## وضعیت اسلایس S2

| مورد | وضعیت |
|---|---|
| US-B-01 تا B-04 + B-10 | ✅ کامل؛ B-T01..B-T27 و B-T31/B-T32 سبز |
| US-B-05 (از S3) | ✅ زودتر انجام شد (خروج) |
| US-B-10 تعریف استوری | فایل `B-identity.stories.md` در بسته سند نبود؛ طبق `traceability.md` معیارها مستقیماً از شناسه‌های فلو استخراج شد: B-T31 + B-T32 [فرض ثبت‌شده] |
| route rename | `/accept-terms` → `/terms/accept`؛ ثبت گروه auth قبل از `/terms/{version}` برای اولویت تطبیق |

## وضعیت ابزارهای کیفیت (S1)

| ابزار | وضعیت |
|---|---|
| `php artisan test` | ✅ ۷۴ پاس (۱۷۹ assertion)، ۰ شکست — شامل ۴۱ تست S0 |
| Larastan (PHPStan سطح ۶) | ✅ بدون خطا؛ در سندباکس با `--memory-limit=1G` اجرا می‌شود (افزونه turbo سازگار PHP سفارشی سندباکس نیست) |
| Pint | ✅ بدون تفاوت (`--dirty`) |
| `composer audit` | ✅ بدون آسیب‌پذیری |
| `gitleaks` | ⏳ در سندباکس نصب نیست؛ پیش از push روی لپ‌تاپ اجرا شود (DoD بند ۶) |
| MariaDB (محلی، مسیر deb) | ✅ migrate:fresh + seeder + دود تست سرویس‌ها روی MariaDB 10.11 موفق؛ تست‌های هم‌زمانی از اسلایس‌های بعدی روی MySQL اجرا می‌شوند |
| `.env` محلی | ✅ از قرارداد `.env.example` بازسازی شد (اسکلت خام لاراول جای آن مانده بود)؛ pepperهای dev تولید شد |
