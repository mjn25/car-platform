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

## وضعیت ابزارهای کیفیت (S0)

| ابزار | وضعیت |
|---|---|
| `php artisan test` | ✅ ۴۱ پاس، ۰ شکست |
| Larastan (PHPStan سطح ۶) | ✅ بدون خطا (`phpstan.neon.dist`) |
| Pint | ✅ بدون تفاوت (`--dirty`) |
| `composer audit` | ✅ بدون آسیب‌پذیری (۲ هشدار اولیه با ارتقای فریم‌ورک/symfony و جایگزینی larastan حل شد) |
| MariaDB پرتابل در سندباکس | ⏳ در حال دانلود؛ تست‌های هم‌زمانی (E-T03 و…) از اسلایس‌های بعدی روی MySQL اجرا می‌شوند |
