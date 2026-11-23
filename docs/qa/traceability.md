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
| B §۶.B6 (B-T28) | تغییر `phone`/`type`/`business_phone` از فرم پروفایل نادیده گرفته شود (Mass assignment محافظت‌شده) | B-T28 | ✅ | `tests/Feature/Identity/ProfileTest.php` |
| B §۶.B6 (B-T30) | لاگ `user.profile_updated` فقط نام فیلدهای تغییرکرده را دارد، نه مقادیر | B-T30 | ✅ | `tests/Feature/Identity/ProfileTest.php` |
| B §۶.B6 (profile) | GET/PUT `/account/profile`؛ به‌روزرسانی جزئی (کلید غایب = حفظ مقدار ذخیره‌شده)؛ پرچم «نیاز به بازبینی» برای تغییر فیلدهای تجاری حساب verified [فرض] | B-T28/B-T30 | ✅ | `tests/Feature/Identity/ProfileTest.php` |
| B §۶.B5.8 (US-B-08) | میدل‌ور `user.active`: حسابی که وضعیتش suspended/banned شود در اولین درخواست بعدی از نشست خارج می‌شود؛ پیام عمومی بدون افشای دلیل داخلی (پرسش باز ۶ در انتظار)؛ `/logout` و `/terms/accept` معاف‌اند | — | ✅ | `tests/Feature/Identity/AccountStatusTest.php` |
| B §۶.B5.7 (US-B-09) | POST `/account/sessions/logout-others`: همه ردیف‌های sessions همین کاربر به‌جز نشست جاری حذف؛ نشست کاربر دیگر دست‌نخورده؛ کاربر با شرایط معلق قبل از حذف به `/terms/accept` هدایت می‌شود | — | ✅ | `tests/Feature/Identity/SessionLogoutTest.php` |
| B §۶.B1 (rework) | فیلدهای ثبت‌نام هم‌تراز سند v2.0: business_name (۳–۱۲۰)، address (۱۰–۳۰۰ فقط showroom/dealership)، city_id، name (۲–۸۰ فقط personal)، دو پذیرش صریح؛ فیلدهای منسوخ v1 حذف شد | B-T19 | ✅ | `tests/Feature/Identity/RegisterCompleteTest.php` |
| C §۶.۱ (C-T09) | `admin:create-owner` تعاملی — تنها راه ساخت مالک؛ هیچ رمز ثابتی در seeder/.env نیست؛ رمز hashed | C-T09 | ✅ | `tests/Feature/Admin/AdminAuthTest.php` |
| C §۵.۱/§۶.۱ (C-T07) | سیاست رمز ادمین: حداقل `admin.password_min_length` + رد رمزهای رایج | C-T07 | ✅ | `tests/Feature/Admin/AdminAuthTest.php` |
| C §۶.۲ (C-T02) | قفل ورود به‌ازای ایمیل **و** IP؛ پیام یکسان برای ایمیل موجود/ناموجود و disabled؛ لاگ `admin.login_failed` با reason هش‌شده بدون ایمیل | C-T02 | ✅ | `tests/Feature/Admin/AdminAuthTest.php` |
| C §۶.۲.۲ (C-T05) | `admin.ip_allowlist` غیرخالی و IP بیرون → 404 روی همه مسیرهای admin پیش از هر بررسی | C-T05 | ✅ | `tests/Feature/Admin/AdminAuthTest.php` |
| C §۶.۲.۵ (C-T01/T10) | بدون 2FA هیچ صفحه‌ای باز نمی‌شود؛ TOTP (RFC 6238، ±۱ گام) با وکتورهای RFC؛ کدهای بازیابی هش‌شده و یک‌بارمصرف؛ ۵ خطا → قفل؛ لاگ 2fa_failed | C-T01/T10 | ✅ | `tests/Feature/Admin/AdminAuthTest.php` |
| C §۵.۲ (C-T03) | نشست ادمین در جدول جدا `admin_sessions` + کوکی جدا `admin_session` (شناسه ۴۰ نویسه، جدید در هر ورود) | C-T03 | ✅ | `tests/Feature/Admin/AdminSessionTest.php` |
| C §۶.۳ (C-T04/T06) | بی‌فعالیتی > `session_idle_minutes` یا عمر > `session_max_hours` → خروج و حذف ردیف؛ ادمین disabled در اولین دسترسی خارج و ردیفش حذف می‌شود | C-T04/T06 | ✅ | `tests/Feature/Admin/AdminSessionTest.php` |
| C §۵ (C-T08/T30) | کاربر عادی به `/admin/*` → 403؛ مهمان → redirect login؛ هدرهای noindex/no-store برای admin/* (از S2) | C-T08/T30 | ✅ | `tests/Feature/Admin/AdminSessionTest.php` |
| C §۷.۱/§۷.۲ (C-T11/T13) | کاتالوگ مجوز ثابت در کد + ماتریس کامل §7.2 برای ۵ نقش سیستمی (مثبت و منفی)؛ مجوزهای ★ فقط مالک؛ مجوز ناشناخته fail-closed | C-T11/T13 | ✅ | `tests/Feature/Admin/AdminRolesTest.php` |
| C §۵/§۶ (C-T31) | اسکن مسیرها: مجموعه مسیرهای admin قفل است و هر مسیر محتوایی `admin.auth + admin.enrolled + admin.permission` دارد؛ استثناهای مستند: login/2FA/logout (پیش‌احراز) و home/password (حساب خود) | C-T31 | ✅ | `tests/Feature/Admin/AdminRolesTest.php` |
| C §۴.۶ (A) | `OwnerPrivilege` واقعی جایگزین Null (singleton در AdminServiceProvider، بعد از Core) | — | ✅ | `tests/Feature/Admin/AdminRolesTest.php` |

## وضعیت اسلایس S3

| مورد | وضعیت |
|---|---|
| US-B-05 (خروج) | ✅ زودتر از موعد (اولین آیتم S3) |
| US-B-06 (پروفایل) | ✅ GET/PUT `/account/profile` + B-T28/B-T30 |
| US-B-08/US-B-09 (وضعیت حساب، خروج از دستگاه‌های دیگر) | ✅ `user.active` میدل‌ور + `/account/sessions/logout-others` |
| US-C-01..C-05 (احراز و نقش ادمین) | ✅ create-owner + ورود رمز+2FA + نشست جدا + کاتالوگ مجوز و نقش‌های سیستم |
| صفحات محتوایی داشبورد (C1/C2/C5/C14/C17...) | ⬜ اسلایس بعدی — بعد از آن ماتریس C-T11 با HTTP کامل می‌شود |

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
