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
| C §۶.۲.۶/§۱۰.۱۶ (C-T07) | `must_change_password` همه مسیرها را می‌بندد (میدل‌ور)؛ تغییر رمز: رمز فعلی + سیاست + حذف همه نشست‌ها + لاگ بحرانی `admin.password_changed` | C-T07 | ✅ | `tests/Feature/Admin/AdminAccountTest.php` |
| C §۱۰.۱۶ (C-T10) | تولید مجدد کدهای بازیابی با Re-auth؛ نمایش یک‌بار؛ هش‌شده در DB؛ کد قدیمی بی‌اثر، کد جدید یک‌بارمصرف | C-T10 | ✅ | `tests/Feature/Admin/AdminAccountTest.php` |
| C §۱۰.۱۶ | فهرست نشست‌های خود + تاریخچه ورود (audit) + خروج از بقیه نشست‌ها | — | ✅ | `tests/Feature/Admin/AdminAccountTest.php` |
| C §۱۰.۱۵ (C-T14/C-T29) | مدیریت ادمین‌ها (مالک): ساخت با رمز موقت یک‌بارنمایش + `must_change_password`؛ تغییر نقش/غیرفعال/فعال/ریست 2FA/خروج نشست‌ها همه با Re-auth + دلیل ≥۱۰؛ مالک خودش را غیرفعال/تنزل نمی‌کند؛ همیشه ≥۱ مالک فعال؛ لاگ‌های admin.created/disabled/enabled/role_changed/2fa_reset | C-T14/C-T29 | ✅ | `tests/Feature/Admin/AdminManagementTest.php` |
| C §۸.۱/§۶.۴ (C-T15/C-T16) | گیت Re-auth: پنجره `admin.reauth_minutes`؛ منقضی → رمز فعلی لازم؛ دلیل کوتاه رد؛ لاگ `admin.reauth_passed` | C-T15/C-T16 | ✅ | `tests/Feature/Admin/AdminManagementTest.php`, `AdminUserStatusTest.php`, `AdminSettingsTest.php` |
| C §۱۰.۱۴ (C-T27) | نمایشگر لاگ حسابرسی (فقط مالک): فیلترها + صفحه‌بندی ۲۵ + زمان شمسی/UTC + بنر زنجیره از آخرین `audit:verify`؛ فقط‌خواندنی کامل (PUT/POST/DELETE → 405) | C-T27 | ✅ | `tests/Feature/Admin/AdminAuditTest.php` |
| C §۱۰.۱۲ (C-T25) | صفحه تنظیمات: گروه‌بندی رجیستری + برچسب فارسی + بازه/enum؛ ذخیره فقط با `Settings::set` و دلیل؛ مقادیر خارج بازه رد؛ تاریخچه هر کلید؛ کلید حساس Re-auth + تأیید دوم؛ هشدار اثر | C-T25 | ✅ | `tests/Feature/Admin/AdminSettingsTest.php` |
| C §۱۰.۳ (C-T17) | کاربران: شماره ماسک در فهرست؛ نمایش کامل با `users.view_phone` + لاگ بحرانی `admin.viewed_user`؛ جستجوی شماره کامل لاگ می‌شود؛ پرونده بدون IP فنی؛ خط زمانی با `users.view_timeline` + لاگ `admin.viewed_user_timeline` و بدون IP/UA | C-T17 | ✅ | `tests/Feature/Admin/AdminUsersTest.php` |
| C §۵.۵ (C §۱۲) | یادداشت داخلی: جدول فقط‌افزودنی `admin_notes` + لاگ `admin.note_added`؛ در پاسخ کاربر نهایی هرگز ظاهر نمی‌شود | — | ✅ | `tests/Feature/Admin/AdminUsersTest.php` |
| C §۱۰.۳/B7 (C-T13/C-T15/C-T20/B-T26) | تعلیق/رفع/مسدودی: ماتریس انتقال B7 در `UserAdminService`؛ دلیل عمومی+داخلی؛ حذف فوری نشست‌ها؛ ban و banned→suspended فقط مالک با Re-auth؛ تغییر نوع فقط مالک؛ مسیر گروهی وجود ندارد | C-T13/C-T15/C-T20/B-T26 | ✅ | `tests/Feature/Admin/AdminUserStatusTest.php` |
| C §۱۰.۰ (C-T32) | خانه: کارت‌ها فقط با مجوز نقش (HTTP)؛ داده از AdminQuery ماژول‌ها با کش ۶۰ ثانیه؛ بنر سلامت + هشدار امنیتی ۲۴ساعته؛ منوی اسکلت gated | C-T32 | ✅ | `tests/Feature/Admin/AdminHomeCardsTest.php` |
| C §۵/§۷ (C-T11) | ماتریس مجوزها با HTTP برای صفحات جدید این اسلایس (users.view/view_phone/view_timeline، notes.write، audit.view، settings.view/edit، admins.manage، users.suspend/ban/change_type) — مثبت و منفی | C-T11 | ✅ | `AdminUsersTest`, `AdminAuditTest`, `AdminSettingsTest`, `AdminManagementTest`, `AdminUserStatusTest` |

## اسلایس S4 (ماژول آگهی — ثبت تا فعال‌شدن)

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| E §۵.۱ (E-T01) | جدول انتقال‌های T1..T14 با ماشین حالت؛ هر انتقال خارج جدول `IllegalTransition` | E-T01 | ✅ | `tests/Feature/Ads/AdStateMachineTest.php` |
| E §۵.۱ (E-T02) | هر انتقال: یک ردیف تاریخچه + لاگ A؛ شکست لاگ بحرانی → rollback کامل | E-T02 | ✅ | `AdStateMachineTest` |
| E §۵.۱ (E-T03) | ارسال تکراری همان آگهی → پیام «قبلاً ارسال شده»، وضعیت و تاریخچه تغییر نمی‌کند | E-T03 | ✅ | `tests/Feature/Ads/AdCreateValidateTest.php` |
| E §۵.۱ (E-T04/E-T63) | هیچ نوشتن مستقیم `->status` خارج از `AdStateMachine` (تست معماری)؛ جدول انتقال بدون draft/rejected→active جز T14 ادمین | E-T04/E-T63 | ✅ | `AdStateMachineTest` |
| E §۶.۱ (E-T05) | کاربر suspended پیش‌نویس نمی‌سازد؛ سقف ۱۰ پیش‌نویس باز [فرض]؛ snapshot شماره تماس | E-T05 | ✅ | `tests/Feature/Ads/AdCreateValidateTest.php` |
| E §۶.۳/§۷ (E-T06) | ذخیره پیش‌نویس ناقص (اعتبارسنجی نرم) موفق؛ submit ناقص → خطای فیلدی | E-T06 | ✅ | `AdCreateValidateTest` |
| E §۷ (E-T07..E-T11) | ناسازگاری مدل/برند؛ بازه سال ۱۳۴۰..جاری+۱ (شمسی) و ۱۹۶۰..جاری+۱ (میلادی)؛ zero→mileage=0 و بدون وضعیت بدنه؛ قواعد قیمت (call/fixed/بازه)؛ قواعد اقساط (پیش‌پرداخت الزامی/کمتر از قیمت؛ نقد بدون پیش‌پرداخت) | E-T07..E-T11 | ✅ | `AdCreateValidateTest` |
| E §۷ (E-T12) | نرمال‌سازی توضیحات: ارقام فارسی، حذف HTML و نویسه کنترلی/ایموجی، فشرده‌سازی فاصله | E-T12 | ✅ | `AdCreateValidateTest` |
| E §۷.۲ (E-T13) | تخلف‌های محتوا (FakeGate) → خطای فیلد description و آگهی draft می‌ماند | E-T13 | ✅ | `AdCreateValidateTest` |
| E §۶.۲ گام ۵ (E-T14) | تصاویر کمتر از `ads.min_images` → submit رد (جدول ad_images آماده؛ خط لوله آپلود در S5) | E-T14 | ✅ | `AdCreateValidateTest` |
| E §۶.۲/§۶.۴ (E-T15/E-T19/E-T20) | submit موفق → `pending_review` (هرگز active) با review_mode طبق `ads.moderation_mode`؛ عنوان/slug یک‌بار ساخته و قفل می‌شوند؛ ارسال مجدد rejected → revision(kind=resubmit) | E-T15/E-T19/E-T20 | ✅ | `AdCreateValidateTest` |
| E §۶.۲ گام ۷ (E-T18) | `checkLimits` exceeded → آگهی draft می‌ماند + پیام شامل دلیل و زمان تلاش مجدد | E-T18 | ✅ | `AdCreateValidateTest` |
| E §۶.۲.۱ (E-T16) | Job ممیزی: approve → active با first_published/last_activated/expires=now+active_days و رویداد `AdVisibilityChanged(true)` | E-T16 | ✅ | `tests/Feature/Ads/AdModerationJobTest.php` |
| E §۶.۲.۱ (E-T17) | review → صف دستی (review_mode=manual)؛ reject → reasons + rejected_by=system + anchor | E-T17 | ✅ | `AdModerationJobTest` |
| E §۶.۲.۱ (E-T55/E-T56/E-T57/E-T58/E-T62) | کرش ارزیابی → آگهی pending می‌ماند و بسته ادامه می‌یابد؛ SLA `ads.auto_review_max_minutes` → manual؛ `manual_only` هرگز خودکار فعال نمی‌کند؛ دو اجرا هر آگهی یک‌بار؛ تصمیم زودتر ادمین رعایت می‌شود | E-T55..E-T62 | ✅ | `AdModerationJobTest` |
| E §۱۳.۳ (E-T48) | scope عمومی فقط `active` را می‌دهد | E-T48 | ✅ | `AdModerationJobTest` |
| E §۳ (E-T50) | `ModerationGate` در production بدون ماژول F بوت نمی‌شود؛ NullModerationGate فقط local/testing | E-T50 | ✅ | `AdModerationJobTest` |
| E §۱۳.۱ | مسیرهای پنل مالک (create/edit/update/submit/preview) با مالکیت‌محور binding؛ آگهی دیگران ۴۰۴ نه ۴۰۳ | — | ✅ | `AdCreateValidateTest` |
| باقی‌مانده‌های ماژول E | ✅ کامل — تصاویر (S5)، ویرایش/فروخته/حذف (S6)، انقضا/تمدید/نردبان/تاریخچه (S7)، ادمین آگهی (S8)، پاک‌سازی و نگهداری (S9)، صفحات عمومی G (S10) | — | ✅ | — |
| Contract های خواندنی برای J/G (`AdHistoryQuery`, `AdPublicResource`) | ⬜ با اسلایس‌های G/J | — | ⬜ | — |

## اسلایس S6 (ماژول آگهی — ویرایش فیلدها، فروخته، حذف: US-E-08..E-10/E-14/E-15)

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| E §۸.۱ (E-T21) | فیلدهای قفل (brand/model/trim/year/calendar/condition) پس از `first_submitted_at` برای مالک رد می‌شوند؛ پیش از آن (پیش‌نویس) آزاد؛ فرم آن‌ها را غیرفعال رندر می‌کند | E-T21 | ✅ | `tests/Feature/Ads/AdFieldEditTest.php` |
| E §۸.۱ گام ۱ (E-T22) | `row_version` فرم با دیتابیس داخل قفل مقایسه می‌شود؛ کهنه → پیام مستند «آگهی در بین زمان تغییر کرده...» و هیچ چیز ذخیره نمی‌شود | E-T22 | ✅ | `AdFieldEditTest` |
| E §۸.۱ گام ۲ (E-T25) | اعتبارسنجی کامل روی داده ترکیبی + `contentViolations` فقط برای فیلدهای تغییرکرده؛ رد توضیحات با شماره → هیچ ذخیره‌ای (نسخه/row_version/وضعیت/لاگ دست‌نخورده) | E-T25 | ✅ | `AdFieldEditTest` |
| E §۱۳.۱ (E-T26) | ویرایش آگهی دیگران ۴۰۴ (نه ۴۰۳) — هر دو لایه کنترلر و سرویس | E-T26 | ✅ | `AdFieldEditTest` |
| E §۸.۱ گام ۳ (E-T60) | PUT بدون تغییر واقعی → بدون وضعیت/نسخه/row_version/لاگ با پیام «تغییری وجود ندارد» | E-T60 | ✅ | `AdFieldEditTest` |
| E §۸.۱ گام‌های ۴..۸ (E-T23 فیلدها) | ویرایش آگهی active = یک نشست ویرایش: revision(قبل) با changed_fields مرتب طبق فهرست فیلدها → اعمال + T12(rule EDIT) → لاگ `ad.edited` با نام فیلدها → رویدادها پس از commit؛ `expires_at` دست‌نخورده؛ row_version دقیقاً +۱ (از T12) | E-T23 | ✅ | `AdFieldEditTest` |
| E §۸.۱ (rejected) | ویرایش آگهی ردشده فقط فیلدهای قفل‌نشده را ذخیره می‌کند (بدون نسخه/بازبینی) و ارسال مجدد کل خط لوله را دوباره اجرا می‌کند (T2) | — | ✅ | `AdFieldEditTest` |
| E §۱۱.۴/§۱۳.۲ | PUT در `pending_review` و سه وضعیت فهرستی → ۴۰۳ بدون تغییر ردیف؛ GET چهار وضعیت فهرستی تا رسیدن فهرست J به پیش‌نمایش می‌رود (با گزارش) | — | ✅ | `AdFieldEditTest` |
| E §۸.۴ (T8) | mark-sold فقط از active/expired؛ `ended_at`+anchor=now؛ خروج فوری از Query عمومی؛ رویداد visibility(false، نه temporary)؛ audit غیربحرانی؛ بقیه وضعیت‌ها ۴۰۳ | — | ✅ | `tests/Feature/Ads/AdSoldDeleteTest.php` |
| E §۸.۴ (T9، E-T40) | حذف نرم از پنج وضعیت نوشتنی؛ `deleted_at`/`ended_at`/anchor پر؛ فوری از عموم و از lookups عادی بیرون؛ ردیف/تصاویر/تاریخچه می‌مانند (purge با L)؛ آگهی sold حذف‌شدنی نیست؛ دوباره‌حذف ۴۰۴ | E-T40 | ✅ | `AdSoldDeleteTest` |
| E §۱۳.۱ | دو مسیر جدید: `POST /panel/ads/{ad}/mark-sold` و `DELETE /panel/ads/{ad}` با مالکیت‌محور binding؛ مهمان → login | — | ✅ | `routes/web.php` |
| رابط کاربری §۸.۱/§۸.۴ | فرم ویرایش برای rejected/active (فیلدهای قفل غیرفعال + row_version پنهان)؛ پیش‌نمایش: «فروخته شد»/«حذف آگهی» با متن تأیید مستند | — | ✅ | `resources/views/panel/ads/edit.blade.php`، `preview.blade.php` |

## اسلایس S15b (بستن شکاف‌های استوری‌های N — US-N-01 و US-N-07)

مرجع: `docs/stories/N-stats.stories.md` + DoD در `README.md`. بازبینی تطبیق استوری‌ها با کد S15 سه شکاف واقعی و دو مورد تأییدشده بدون تغییر نشان داد.

| یافته | رفتار | تست/تغییر | وضعیت |
|---|---|---|---|
| US-N-01: بازهٔ آمار | سوییچ چهارگانه «امروز / ۷ روز / ۳۰ روز / از زمان انتشار» بر پایهٔ روز تقویمی تهران؛ مقدار نامعتبر به ۷ روز برمی‌گردد | `AdStatsController::forAd` + n_t23b | ✅ |
| US-N-01: «هنوز آمار ندارد» | آگهی هرگز منتشرنشده (draft/pending/rejected با صفرها) پیام اختصاصی می‌گیرد به‌جای کارت‌های صفر | n_t23c | ✅ |
| US-N-07: افشای شمارش ناشناس | متن seed حریم خصوصی جملهٔ صریح «ناشناس و بدون کوکی ردیابی و بدون ذخیرهٔ آی‌پی» را دارد (نسخه راهنما؛ نهایی [حقوقی]) | TermsSeeder + n_t07b | ✅ |
| DoD #5: متن فارسی در کد | همهٔ رشته‌های ویوهای N به `lang/fa/stats.php` منتقل شد (کارت‌ها، بازه‌ها، دکمهٔ شماره، پیام ۴۲۹/خطا با `Js::from`) | بازنویسی ویوها | ✅ |
| بازبینی XSS blade | تنها `{!! !!}` باقی‌مانده رندر Markdown شرایط است و با `html_input=strip` + `allow_unsafe_links=false` سخت‌گیرانه شده؛ تغییر لازم نداشت | TermsPageController | ✅ بدون تغییر |
| public/media/.htaccess | مقایسهٔ بایت‌به‌بایت با ثابت checker برابر است (diff قبلی آرتیفکت sed بود)؛ تست AdImageCheckEnvTest پوشش می‌دهد | — | ✅ بدون تغییر |
| خروجی دستورهای artisan | اسکن فرمان‌ها: هیچ داده حساس (شماره/IP) در خروجی چاپ نمی‌شود؛ اجرای واقعی در سندباکس به‌خاطر خاموشی MariaDB ممکن نشد (مستند در چک‌لیست لانچ) | اسکن + مستندسازی | ✅ |
| MySQL واقعی | سندباکس باینری mysqld/sudo ندارد؛ سازگاری MySQL در upsert دوگرامری با بازبینی کد و تست پوشش sqlite تأیید — اجرای `migrate` روی هاست | — | ⬜ هاست |
| mutation (Infection) | نصب نیست؛ خارج از سندباکس | — | ⬜ |
## اسلایس S15 (ماژول N — آمار هر آگهی: beacon، مشاهدهٔ شماره، صفحات پنل/نمایشگاه/ادمین)

سند مرجع: `docs/flows/N-stats.md` (N1؛ N2 خارج از دامنه). شمارش با beacon سبک پس از بارگذاری (`POST /e`، پاسخ ۲۰۴ بی‌صدا)؛ ذخیرهٔ تجمیعی روزانهٔ تهران + دفتر dedupe موقت؛ هویت بازدیدکننده فقط هش روزانهٔ ۱۶نویسه‌ای (STATS_PEPPER، بدون IP/UA/کوکی). حذف آمار فقط از طریق قرارداد Core `AdStatsDirectory` که AdPurger صدا می‌زند (سند N قرارداد AdStatsPurger نامیده بود؛ همان مجرا با نام موجود).

| معیار | رفتار | تست | وضعیت | فایل |
|---|---|---|---|---|
| N-T01 | یک بازدیدکنندهٔ تازه → impressions روز تهران +۱ | n_t01 | ✅ | `AdStatsRecorder` |
| N-T02 | تکرار در پنجرهٔ `stats.dedupe_minutes` → شمارنده ثابت | n_t02 | ✅ | dedupe INSERT-IGNORE |
| N-T03 | view → views+1 و unique_views+1؛ بار دوم در همان روز با فاصلهٔ >۳۰ دقیقه: views+1 ولی unique ثابت | n_t03 | ✅ | سبد نیم‌ساعته/روزانه |
| N-T04 | آگهی غیر active (pending/expired/deleted) شمرده نمی‌شود | n_t04 | ✅ | `BeaconController` |
| N-T05 | مالکِ لاگین‌شده شمرده نمی‌شود | n_t05 | ✅ | فیلتر مالک/ادمین |
| N-T06 | UA ربات یا خالی → ۲۰۴ بدون شمارش | n_t06 | ✅ | `stats.bot_user_agents` |
| N-T07 | >۳۰ شناسه / نوع نامعتبر / Origin بیگانه → ۲۰۴ بی‌صدا | n_t07 | ✅ | اعتبارسنجی شکل + هم‌دامنه |
| N-T08 | شناسه‌های تکراری در یک درخواست یک‌بار شمرده می‌شوند | n_t08 | ✅ | array_unique |
| N-T09 | `stats.enabled=false` → هیچ شمارشی | n_t09 | ✅ | کلید اضطراری |
| N-T10 | ده آگهی → به‌روزرسانی شمارنده‌ها با **یک** Query تجمیعی (تست تعداد Query) | n_t10 | ✅ | upsert افزایشی raw |
| N-T11 | خطای دیتابیس → ۲۰۴ بدون استثنای قابل‌مشاهده؛ لاگ برنامه | n_t11 | ✅ | try در Recorder |
| N-T12 | مشاهدهٔ شمارهٔ آگهی active → JSON شماره، phone_reveals+1، هدر no-store | n_t12 | ✅ | `PhoneRevealController` |
| N-T13 | آگهی غیر active → ۴۱۰ و بدون شماره | n_t13 | ✅ | — |
| N-T14 | بیش از ۲۰ درخواست در ساعت از یک بازدیدکننده → ۴۲۹ | n_t14 | ✅ | RateLimiter per hash |
| N-T15 | مشاهدهٔ ۱۵+ آگهی متفاوت در ساعت → مسدودیت یک‌ساعته + لاگ `phone_reveal.blocked` بدون شماره/IP | n_t15 | ✅ | الگوی جمع‌آوری (Cache + audit) |
| N-T16 | شماره در هیچ HTML/JSON عمومی نیست (اسکن متن) | n_t16 | ✅ | — |
| N-T17 | مشاهدهٔ شمارهٔ آگهی خودش شمرده نمی‌شود | n_t17 | ✅ | — |
| N-T18 | مسیر شماره در گروه web با ValidateCsrfToken است (اجرای واقعی CSRF در تست‌های Laravel با runningUnitTests میان‌بر می‌شود — به‌صورت ساختاری اثبات شد) | n_t18 | ✅ | — |
| N-T19 | در جدول‌های آمار هیچ ستون IP/UA/شمارهٔ خام نیست؛ فقط visitor_hash ۱۶نویسه‌ای | n_t19 | ✅ | اسکن ستون‌ها |
| N-T20 | هش بازدیدکننده بین دو روز تهران یکسان نیست (نمک روزانه) | n_t20 | ✅ | `VisitorHash` |
| N-T21 | `stats:purge-dedupe` ردیف‌های کهنه را در دستهٔ ۵۰۰۰ حذف می‌کند و `ad_daily_stats` دست‌نخورده می‌ماند | n_t21 | ✅ | `PurgeDedupeCommand` |
| N-T22 | برای شمارش نمایش/بازدید هیچ رویداد حسابرسی ثبت نمی‌شود | n_t22 | ✅ | — |
| N-T23 | صفحهٔ آمار مالک: سه کارت + نمودار ۷ روزه + «آمار تقریبی است» | n_t23 | ✅ | `panel.ads.stats` |
| N-T24 | آمار آگهی دیگری → ۴۰۴ | n_t24 | ✅ | owner-scoped |
| N-T25 | مخرج صفر → نرخ‌ها «—» | n_t25 | ✅ | — |
| N-T26 | ادمین با `ads.view` در جزئیات آگهی آمار می‌بیند (read-only، از طریق قرارداد)؛ بدون مجوز نه | n_t26 | ✅ | `AdminAdController` |
| N-T27 | `AdPublicResource` هیچ فیلد آماری ندارد | n_t27 | ✅ | — |
| N-T28 | حذف آمار با purge آگهی از طریق قرارداد (AdPurger → purgeForAd) | n_t28 | ✅ | `StatsDirectoryService` |
| N-T29 | هیچ ورودی رتبه‌بندی از جدول‌های آمار خوانده نمی‌شود | n_t29 | ✅ | تست معماری |
| J-T18 | جمع‌های صفحهٔ آمار نمایشگاه = جمع `ad_daily_stats` آگهی‌های همان کاربر؛ آگهی دیگری نیست | j_t18 | ✅ | `AdStatsQuery::totalsForUser` |
| J-T19 | CSV آمار: سقف ۵۰۰۰ ردیف، فرمول‌ایجکشن خنثی (`'=…`)، بدون دادهٔ بازدیدکننده، BOM برای اکسل | j_t19 | ✅ | `AdStatsController::csv` |
| ریشه‌یابی مهم | باگ هسته: upsert پیش‌فرض مقادیر مطلق می‌نویسد؛ با دستور raw افزایشی دو-گرامری (MySQL `values()`، sqlite `excluded.`) جایگزین شد تا دو درخواست هم‌زمان overwrite نکنند | n_t03 | ✅ | `bumpCounters` |
| ملاحظات | beacon از CSRF معاف است (هم‌دامنه + throttle + شکل)؛ Job ساعتی `stats:purge-dedupe` قبل از لانچ در cron ثبت می‌شود (S16)؛ N2 (آمار کل سایت) خارج از دامنه؛ «نمایش در نتایج» بارگذاری صفحه حساب می‌شود نه viewport (پیشنهاد سند) | — | ⬜ | — |

## اسلایس S14 (ماژول M — بخش ۲: سفارش، پرداخت درون‌برنامه‌ای با درگاه جعلی، امکانات و ادمین مالی)

سند مرجع: `docs/flows/M-packages.md` §6/§7.2/§7.4. پرداخت همچنان خاموش است (`payments.enabled=false`)؛ مسیر پرداخت با `PayGateway` (پیاده‌سازی جعلیِ قابل‌تست: ok/mismatch/decline) باز شده و درگاه واقعی فقط با اینماد جایگزین می‌شود.

| معیار | رفتار | تست | وضعیت | فایل |
|---|---|---|---|---|
| M-T02 | مبلغ دست‌کاری‌شدهٔ مرورگر نادیده گرفته می‌شود — قیمت فقط از کاتالوگ (OrderService مبلغی از ورودی نمی‌گیرد) | m_t02 | ✅ | `OrderService` |
| M-T01 | قیمت هنگام ایجاد سفارش در `order_items` کپی می‌شود؛ تغییر بعدی `plan_prices` اثر ندارد | m_t01 | ✅ | `OrderService` |
| M-T05 (جریان) | برند بدون نگاشت → ردهٔ پیش‌فرض tier_1 و قیمت ×۰.۸ | m_t05 | ✅ | `PlanCatalog::tierForBrand` |
| M-T04 | همان `idempotency_key` دو بار → یک سفارش | m_t04 | ✅ | `OrderService` |
| M-T03 | `payments.enabled=false` → هیچ سفارش/پرداختی ساخته نمی‌شود و پیام «پرداخت هنوز فعال نیست» | m_t03 | ✅ | `OrderService::persist` |
| M-T06 | callback همیشه Verify سمت‌سرور؛ فقط با تأیید: `payments.verified`، `orders.paid`، امکانات، فاکتور، لاگ بحرانی `order.paid` — همه در یک تراکنش | m_t06 | ✅ | `VerifyService` |
| M-T07/M-T26 | مغایرت مبلغ → `payment.verify_mismatch` (بحرانی) + سفارش `failed` + هیچ امکانی؛ شمارنده در کارت هشدارهای امنیتی C (`CardRegistry`) | m_t07, m_t26 | ✅ | `VerifyService`، `CardRegistry` |
| M-T08 | callback تکراری → نتیجهٔ قبلی؛ هیچ فاکتور/امکان دومی | m_t08 | ✅ | `VerifyService` (قفل `lockForUpdate`) |
| M-T09 | `payments:reconcile`: سفارش pending قدیمی‌تر از `billing.order_expire_minutes` با استعلام درگاه کامل می‌شود | m_t09 | ✅ | `ReconcilePaymentsCommand` |
| M-T10 | هیچ شماره کارت/CVV در `payments` و `raw_response` (اسکن تست) | m_t10 | ✅ | — |
| M-T11 | مبلغ ذخیره‌شده تومان است؛ تبدیل ×۱۰ فقط داخل لایه درگاه جعلی | m_t11 | ✅ | `FakeGateway` |
| M-T12 | پکیج برای آگهی `pending_review` → `scheduled`؛ با فعال‌شدن آگهی و `entitlements:tick` → `active` | m_t12 | ✅ | `EntitlementService::tick` |
| M-T13 | انقضای آگهی → امکانات `ended`؛ انتظار تأیید → `paused` | m_t13 | ✅ | `EntitlementService::tick` |
| M-T14 | `ads:auto-bump` دو بار در یک روز تهران → یک‌بار؛ از دفتر اعتبار کم نمی‌کند | m_t14 | ✅ | `AutoBumpCommand` |
| M-T15 | سنجاق بالای `pin.max_per_list` در فهرست مدل → `scheduled` | m_t15 | ✅ | `EntitlementService::initialStatus` |
| M-T16 | `sms_notify` با پرچم خاموش هیچ پیامی نمی‌فرستد (فرستنده با S/P2 می‌آید و پرچم را دوباره چک می‌کند) | m_t16 | ✅ | — |
| M-T17 | `AdPublicResource` فقط `badges/pinned` می‌فروشد؛ بدون قیمت/سفارش (تست کلیدهای E-T46 به‌روز شد) | m_t17 | ✅ | `AdPublicResource` |
| M-T19 | پایان اشتراک (بدون مهلت) → آگهی مازاد از قدیمی‌ترین انتشار `expired` با `rule_code=PLAN_ENDED` در `ad_status_history` (append-only) + پیام صندوق | m_t19 | ✅ | `SubscriptionLifecycle::demoteAds` |
| M-T21/M-T22 | نردبان دستی نمایشگاه: ۱ اعتبار از دفتر فقط‌افزودنی کم می‌شود؛ بدون اعتبار رد با پیام (فارسی در `lang/fa/packages.php`) | m_t22 | ✅ | `CreditService`، `AdService::bump` |
| M-T23 | اعطای دستی ادمین بدون دلیل → 422؛ با دلیل → لاگ بحرانی `entitlement.granted_by_admin` | m_t23 | ✅ | `EntitlementService::grantAsAdmin` |
| M-T24 | بازپرداخت دستی: فقط سفارش `paid`، با Re-auth و دلیل → `refunded`، امکانات `ended`، لاگ بحرانی `refund.marked` | m_t24 | ✅ | `RefundService`، `Reauth` |
| M-T25 | فهرست سفارش/رسید هر کاربر فقط ردیف‌های خودش | m_t25 | ✅ | `OrderQuery::forUser` |
| گاردها | C-T31 اسکن مسیرهای ادمین با ۴ مسیر جدید به‌روز شد؛ قانون «بدون فارسی در کد» رعایت شد (رشته‌ها به `lang/fa/packages.php`) | تست‌های معماری | ✅ | — |
| ملاحظات | درگاه جعلی هیچ پول واقعی نمی‌گیرد؛ `PAYMENT_GATEWAY` در env، جایگزینی درگاه واقعی با اینماد؛ Jobها هنوز در `bootstrap/console.php` زمان‌بندی نشده‌اند (قبل از لانچ)؛ بلوک «مرتبط‌ها» و رتبه‌بندی سنجاق در صفحات عمومی با H/G نهایی می‌شود | — | ⬜ | — |

## اسلایس S13 (ماژول M — بخش ۱: کاتالوگ پکیج‌ها و مجرای سقف‌ها؛ پرداخت خاموش)

سند مرجع: `docs/flows/M-packages.md`. دامنهٔ این اسلایس: ساختار ۱۲ جدولی §5 (شامل جداول سفارش/پرداخت برای اسلایس بعد)، سید کاتالوگ (۳ رده برند، ۳ پکیج آگهی، ۴ اشتراک نمایشگاه با مقادیر نمونهٔ سند [فرض])، قرارداد `LimitResolver` (§7.1) و اتصال F و نوار مصرف نمایشگاه به آن، اشتراک آزمایشی رایگان (§4.3) و صفحهٔ طرح‌ها. پرداخت هنوز خاموش است (`payments.enabled=false`).

| معیار | رفتار | تست | وضعیت | فایل |
|---|---|---|---|---|
| M-T18 | نمایشگاه فاز رایگان → اشتراک `showroom_trial` خودکار (idempotent) و سقف‌های ۲۰/۱۰ از `LimitResolver` | m_t01, m_t02 | ✅ | `SubscriptionService`، `PlanLimitResolver` |
| M §7.1 | F از طریق `LimitResolver` سقف می‌خواند؛ هرگز جدول‌های M را مستقیم نمی‌خواند؛ کاربر شخصی همان تنظیمات سراسری (بدون تغییر رفتار) | m_t04, m_t09 | ✅ | `RealModerationGate::checkLimits` |
| M §4.1 | طرح پولی (`showroom_s`) → سقف‌های خودش (۵۰/۲۰، بالابر ۳۰۰/ماه → ۳/روز [فرض ÷۳۰]) | m_t03 | ✅ | `PlanLimitResolver` |
| M-T05 | برند بدون نگاشت رده → رده پیش‌فرض tier_1 + هشدار لاگ | m_t07 | ✅ | `PlanCatalog::tierForBrand` |
| M-T01 (بخش کاتالوگ) | قیمت هر طرح بر اساس رده از `plan_prices` (تی‌۲ = مبنا [فرض]؛ تی‌۱ ×۰.۸، تی‌۳ ×۱.۲۵)؛ کپی به سفارش در اسلایس بعد | m_t08 | ✅ | `PlanCatalog::priceOf` |
| M-T20 | کاربر شخصی از `/showroom/plans` به `/panel/orders` هدایت می‌شود [فرض نزدیک‌ترین معادل]؛ نمایشگاه صفحهٔ طرح‌ها را با ۴ طرح و برچسب «به‌زودی» می‌بیند | m_t05, m_t06 | ✅ | `RedirectToOwnPanel`، ویوی plans |
| M-T21 (بخش سید) | اعتبار بالابر ماهانهٔ طرح یک‌بار در دفتر فقط‌افزودنی `credit_ledger` با `balance_after` ثبت می‌شود | m_t01, m_t02 | ✅ | `SubscriptionService` |
| نوار مصرف J | سقف نوار از طرح فعال (نه `showroom.trial_max_active`) — مقدار پیش‌فرض همان ۲۰ است پس J-T11/J-T18 بدون تغییر رفتار سبز ماندند | j_t12 (موجود) | ✅ | `ShowroomController::index` |
| به‌روزرسانی تست | j_t18 از کد `showroom_trial` به نام خوانا «اشتراک آزمایشی نمایشگاه» تغییر کرد (ویوی جدید کاتالوگ واقعی را می‌فروشد) | j_t18 | ✅ | — |
| فرض‌های S13 | مقادیر plan_features (۲۰/۱۰/۱۰۰ و...) از نمونه‌های سند؛ مدت اشتراک‌ها ۳۰ روز؛ بالابر ماهانه ÷۳۰ برای سهمیهٔ روز؛ نگاشت شخصی↔تنظیمات سراسری؛ مسیر شخصیِ «طرح‌ها» → سفارش‌ها؛ سیم‌کشی manualBumpPerDay به نردبان E در اسلایس پرداخت | — | — | — |
| خارج از دامنه (S13) | سفارش/پرداخت/Verify/callback/reconcile، امکانات آگهی (برچسب سبز/بالابر خودکار/سنجاق)، grace و PLAN_ENDED (M-T19)، اعطای ادمین/بازپرداخت (M-T23/T24)، هشدار امنیتی M-T26 — اسلایس بعد (M بخش ۲) | — | ⬜ | — |

## اسلایس S12 (ماژول F — سقف‌ها و ممیزی واقعی: قرارداد E §3/§7.2/§6.2.1)

ماژول F سند فلو مستقل ندارد؛ مشخصات کامل آن در سند E است (قرارداد Gateها §3، تخلف‌ها §7.2، ارزیابی §6.2.1، سقف‌ها §6.2 گام ۷ و §8.2). پیاده‌سازی: `RealModerationGate` در ماژول Ads (بدون سند جداگانه برای F، این محل [فرض] ثبت شده است)؛ بایندینگ با env `AD_MODERATION_GATE` — در production الزامی است و Null فقط در local/testing bind می‌شود (E-T50 محفوظ).

| معیار | رفتار | تست | وضعیت | فایل |
|---|---|---|---|---|
| E §7.2 PHONE_IN_TEXT | شماره موبایل/ثابت با ارقام فارسی و جداکننده‌ها → خطای سخت description؛ آگهی draft می‌ماند | f_t01 | ✅ | `RealModerationGate` |
| URL_IN_TEXT | لینک/دامنه از فهرست پسوندهای config | f_t02 | ✅ | همان |
| SOCIAL_HANDLE | @id و واژه‌های شبکه‌های اجتماعی (config) | f_t03 | ✅ | همان |
| PROMO_TEXT | تبلیغ نمایشگاه/نمایندگی/عمده (config) | f_t04 | ✅ | همان |
| NOT_PERSIAN | درصد حروف فارسی < `ads.description.min_persian_percent` (کلید جدید، پیش‌فرض ۵۰)؛ متن کوتاه‌تر از ۲۰ حرف قضاوت نمی‌شود | f_t05 | ✅ | همان |
| REPEATED_CHARS | تکرار ≥۱۱ نویسه یکسان یا یک واژه ≥۶ بار | f_t06 | ✅ | همان |
| PROFANITY | فهرست config | f_t07 | ✅ | همان |
| — | متن تمیز صفر تخلف | f_t08 | ✅ | همان |
| E §6.2 گام ۷ سقف فعال | `ads.max_active_per_user` (کلید جدید، پیش‌فرض ۵) → پیام «سقف...» با session error؛ آگهی draft می‌ماند، **رد نیست** (E-T18)؛ همین سقف روی renew اعمال می‌شود | f_t09 | ✅ | `checkLimits` |
| سقف مشابه هم‌مدل | `ads.max_active_same_model` (کلید جدید، پیش‌فرض ۲) برای جلوگیری از آگهی‌های تکراری هم‌مدل [فرض] | f_t10 | ✅ | همان |
| سقف ثبت روزانه | `ads.submits_per_day` (کلید جدید، پیش‌فرض ۱۰) + retryAt = آغاز فردا (تقویم تهران) | f_t11 | ✅ | همان |
| E §6.2.1 approve | آگهی معمولی → AUTO_OK → دستور ممیزی آن را active می‌کند (actor=system) | f_t12 | ✅ | `evaluate` |
| تکراری مشکوک | مالک + مدل + قیمت یکسان → review DUPLICATE_SUSPECTED با یادداشت داخلی حاوی شناسهٔ آگهی همزاد؛ دستور ممیزی به صف دستی می‌برد (review_mode=manual، rule_code در ad_status_history) | f_t13 | ✅ | همان |
| قیمت غیرعادی | فاصله از میانهٔ قیمت فعالان هم‌مدل > `ads.review.price_outlier_percent` (کلید جدید، ۸۰) با حداقل نمونهٔ `ads.review.outlier_min_sample` (کلید جدید، ۳) → review PRICE_OUTLIER | f_t14 | ✅ | همان |
| E-T50 بایندینگ | testing/local → Null؛ production بدون gate → بوت ممنوع؛ با کلاس پیکربندی‌شده → همان | f_t15 | ✅ | `AdsServiceProvider::gateClassFor` |
| فرض‌های S12 | F در ماژول Ads زندگی می‌کند (سند جدا ندارد)؛ قاعدهٔ همزاد = مالک+مدل+قیمت (مقایسهٔ توضیحات کنار گذاشته شد چون فیکسچرهای واقعی هم متن یکسان دارند)؛ فهرست واژه‌ها در config/ads.php (داده، نه پیام)؛ پیش‌فرض‌های کلیدهای جدید [فرض] | — | — | — |
| خارج از دامنه | سقف‌های پلنی M (اعتبار بالابر/طرح) — نوار مصرف نمایشگاه از showroom.trial_max_active باقی است؛ ارزیابی تصاویر با هوش مصنوعی | — | ⬜ | — |

## اسلایس S11 (ماژول J — پنل‌های کاربر: US-J-01..J-20)

ماژول جدید `Panels` + مکمل‌های Identity (پیام) و Ads (AdCloner، findOwned). رشته‌های فارسی سرور در `lang/fa/panel.php` (قاعدهٔ بدون-فارسی-در-کد).

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| J §2 تفکیک | personal روی /showroom/* → ریدایرکت نرم به /panel و برعکس؛ مسیرهای نوشتن E مشترک و مستثنا | J-T01 | ✅ | `RedirectToOwnPanel` |
| J-T02 | تغییر نوع توسط ادمین → درخواست بعدی به پنل درست، نشست قطع نمی‌شود (middleware هر درخواست دوباره می‌خواند) | J-T02 | ✅ | همان |
| J-T03 | مسیر {ad} فقط برای مالک؛ دیگران ۴۰۴ | J-T03 | ✅ | resolveAd (S4) |
| J-T04 | پنل‌ها نیاز به ورود + هدر noindex/no-store (`panel` و `showroom` به private_paths اضافه شد) | J-T04 | ✅ | `NoIndexForPrivate` |
| J §3.1 تب‌ها | فعال/در انتظار/ردشده/پیش‌نویس/آرشیو با شمارنده؛ صفحه‌بندی panel.list_page_size=10؛ جستجوی عنوان | J-T05..T09 | ✅ | `PanelAdsListController`، `panel/ads/index.blade.php` |
| J-T05 | pending فقط‌خواندنی در تب، PUT ۴۰۳ (کد موجود §۸.۱)، edit → پیش‌نمایش | J-T05 | ✅ | همان + `AdFieldEditor` |
| J-T06/T07 | آرشیو فقط ردیف خلاصه (بدون ویرایش/جزئیات)؛ ردیف‌های قدیمی‌تر از retention.user_view_months مخفی ولی در DB | J-T06, J-T07 | ✅ | `AdHistoryQuery` (S7) |
| J-T08 | کارت ردشده: فقط دلیل عمومی، هرگز داخلی | J-T08 | ✅ | ویو |
| J-T09 | هشدار «از نمایش خارج می‌شود» در فرم ویرایش active؛ پس از ذخیره → pending | J-T09 | ✅ | `panel/ads/edit.blade.php` |
| E §13.1 duplicate | «ثبت آگهی مشابه» فقط از غیرفعال (۴۰۳ از active)؛ پیش‌نویس جدید بدون تصویر و با کاتالوگ باز | J-T10 | ✅ | `AdCloner`، `PanelAdController::duplicate` |
| J §3.3 پیام‌ها | صندوق خواندنی + شمارنده خوانده‌نشده + فیلتر «مربوط به آگهی X»؛ خواندن با باز کردن صندوق؛ هرگز یادداشت داخلی | J-T11 | ✅ | `UserMessageService`، `panel/messages` |
| J §4.1 داشبورد | نوار مصرف (سقف از showroom.trial_max_active [فرض تا M])، ثبت امروز، کارت‌های وضعیت، هشدار انقضای showroom.expiry_warning_days | J-T11 (بار) | ✅ | `ShowroomController`، `showroom/home` |
| J §4.2 جدول | ستون‌ها + فیلتر وضعیت + جستجو + صفحه‌بندی showroom.list_page_size=25 + تب آرشیو فقط‌فهرستی | J §4.2 | ✅ | `ShowroomAdsController`، `showroom/ads` |
| J-T12..T16 گروهی | سقف showroom.bulk_max رد کل دسته؛ نردبان گروهی با سقف روزانه → فقط مواردی که می‌رسد با خلاصه per-item؛ هر مورد جدا لاگ (ad_status_history) و جدا نتیجه؛ شناسه غریبه/جعلی به‌ازای هر مورد رد و بقیه ادامه؛ حذف گروهی نیازمند تایپ «حذف» | J-T12..T16 | ✅ | `ShowroomBulkService` |
| J-T20 فاز رایگان | payments.enabled=false → فقط showroom_trial فعال، بقیه به‌زودی، بدون دکمه خرید؛ سفارش‌ها: «هنوز سفارشی ندارید» | J-T20 | ✅ | `showroom/plans`، `showroom/orders` |
| خارج از دامنه | J-T18/T19 (جمع آمار و CSV) ماژول N؛ خرید M؛ صفحهٔ آمار نمایشگاه «به‌زودی»؛ ارسال پیام از سمت ادمین (C) هنوز ساخته نشده — صندوق با سرویس تست می‌شود | — | ⬜ | — |
| کشف S11 | سرویس bump فقط جدول ad_bumps می‌نوشت و ستون نردبانی ads.bumped_at (که فهرست عمومی S10 با آن ترتیب می‌دهد) را به‌روز نمی‌کرد — در تراکنش bump اصلاح شد | — | ✅ | `AdService::bump` |
| فرض‌های S11 | سقف نمایشگاه در فاز رایگان از کلید جدید `showroom.trial_max_active` (تا وقتی M طرح‌های واقعی را بیاورد)؛ «ثبت امروز» = first_submitted_at از ابتدای روز UTC؛ پنل نمایشگاهی‌ها → /showroom/messages همان صندوق است؛ مسیرهای /showroom به private_paths اضافه شد | — | — | — |

## اسلایس S10 (ماژول G — نمایش عمومی و سئو: US-G-01..G-05)

سند G هنوز نوشته نشده (⬜ در نقشه)؛ این اسلایس از قواعد پراکندهٔ E (§۶.۴، §۷.۱، §۸.۴، §۱۱، §۱۳، E-T59) و ردیف G در 00-overview (فهرست، فیلتر، URL، sitemap، schema، ۴۱۰) ساخته شد. ماژول `PublicSite` به هیچ مدل ماژول دیگر وارد‌نمی‌شود (قاعدهٔ معماری) — همهٔ خواندن‌ها از کلاس‌های پشتیبانی E (`AdPublicListing`، `AdPublicResource`، `ImageStorage`) می‌آیند.

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| G: صفحهٔ آگهی | URL کانونی `/ads/{id}-{slug}` (§۶.۴)؛ فقط active رندر می‌شود؛ allow-list §۱۳.۳ بدون `contact_phone`/`admin_note`/`reject_reason`/`user_id`؛ JSON-LD؛ canonical | G-T01 | ✅ | `PublicAdController::show`، `show.blade.php` |
| G: URL | اسلاگ اشتباه یا id بدون اسلاگ → **۳۰۱** به کانونی؛ id ناموجود → ۴۰۴ | G-T02 | ✅ | `PublicAdController::show` |
| G: ۴۱۰ | `sold` و `deleted` (حتی soft-deleted) → **۴۱۰ دائمی** بدون هیچ محتوایی از آگهی + noindex (§۸.۴) | G-T03 | ✅ | `gone.blade.php` |
| G: ۴۰۴ موقت (E-T59) | draft/pending/rejected/expired/suspended → ۴۰۴ موقت، **هرگز ۴۱۰** | G-T04 | ✅ | `PublicAdController::show` |
| G: فهرست | فقط active؛ ترتیب نردبانی (bumped desc، سپس last_activated، سپس id)؛ فیلترهای برند/شهر/وضعیت/بازهٔ قیمت؛ صفحه‌بندی ۲۰؛ آگهی sold فوراً بیرون | G-T05 | ✅ | `AdPublicListing`، `index.blade.php` |
| G: sitemap/robots | sitemap فقط home+/ads+آگهی‌های active با lastmod؛ robots مسیرهای /panel و /admin را می‌بندد | G-T06 | ✅ | `PublicAdController::sitemap/robots` |
| E §۱۳.۳ ارتقا | `AdPublicResource` به شکل دقیق سند: نام‌های برند/مدل/شهر، تصاویر فقط medium/thumb، `seller {public_id, type, display_name, is_verified}` (dealer: businessName)؛ تست E-T46 به‌روز شد | E-T46 | ✅ | `AdPublicResource` |
| فرض‌های S10 | کش رویداد‌محور AdEdited/AdBumped (بند §۱۲) فعلاً پیاده نشده — تک‌نوده و دادهٔ کم؛ صفحه‌بندی ۲۰ [فرض]؛ is_verified = verification_status==='approved' [فرض]؛ JSON-LD = Product/Offer [فرض]؛ صفحهٔ آگهی در دورهٔ بررسی ۴۰۴ موقت است (نه ۴۱۰) | — | — | — |

## باگ‌فیکس BUG-01 (مرتب‌سازی روی ستون ناموجود `sort`)

| استوری | شرح | وضعیت | فایل |
|---|---|---|---|
| BUG-01 | «خانهٔ عمومی» و «فهرست عمومی» چیپ‌های برند را با `orderBy('sort')` می‌خواندند، در حالی که ستون `sort` در قرارداد کاتالوگ D (E §۳، `d_create_catalog_tables`) تعریف نشده؛ sqlite در محیط تست این خطا را بی‌صدا نادیده می‌گرفت (رفتار رشتهٔ دابل‌کوت) و MySQL/MariaDB صفحهٔ خانه را با SQLSTATE 42S22 و خطای ۵۰۰ می‌بست — با preview روی MariaDB محلی کشف شد | ✅ | `app/Modules/PublicSite/Http/Controllers/PublicHomeController.php`، `PublicAdController.php` |

> نتیجه: `orderBy('sort')` حذف شد (ترتیب طبیعی id)؛ suite ۵۳۲ سبز، Pint و PHPStan بدون خطا، صفحهٔ خانه روی MariaDB محلی 200.

## اسلایس S9 (ماژول آگهی — پاک‌سازی، نگهداری و قرارداد عمومی: US-E-17..E-21، E-T42..T48)

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| E §۱۱.۳ (E-T42) | `AdPurger::purge` آگهی با anchor ۲۵ ماه را کامل پاک می‌کند (فایل‌ها، images، revisions، bumps، آمار از طریق قرارداد N، رکورد) و `ad_status_history` می‌ماند؛ لاگ بحرانی `ad.purged` فقط با شناسه؛ آگهی ۲۳ ماهه، دارای legal hold، active و pending پاک نمی‌شود؛ `purgeEligible` ورودی دسته‌ای L | E-T42 | ✅ | `AdPurger`، `AdStatsDirectory` + `NullAdStatsDirectory` |
| E §۹.۴/§۱۱.۳ (E-T43) | فایل غایب purge را متوقف نمی‌کند (log+continue)؛ `ads:sweep-orphans` فقط فایل‌های بدون رجوع قدیمی‌تر از ۲۴ ساعت را حذف می‌کند (سقف ۱۰۰۰)؛ فایل تازه و رجوع‌شده می‌مانند | E-T43 | ✅ | `AdPurger::deleteImageFiles`، `SweepOrphansCommand` |
| E §۱۰ (E-T44) | `ads:cleanup-drafts` پیش‌نویس قدیمی‌تر از `ads.draft_ttl_days` را T13 حذف می‌کند (anchor + تاریخچه + رویداد)؛ پیش‌نویس تازه و آگهی فعال دست‌نخورده؛ ۵۰۰ در اجرا، idempotent | E-T44 | ✅ | `CleanupDraftsCommand` |
| E §۹.۴ (E-T45) | `ads:purge-images` فایل‌های تصویری آگهی‌های غیرفعال کاربر **شخصی** پس از `retention.personal_image_days` از anchor را فیزیکی حذف می‌کند و ردیف‌ها با `deleted_at` می‌مانند؛ آگهی تازه و کاربر dealer دست‌نخورده | E-T45 | ✅ | `PurgeImagesCommand` |
| E §۱۳.۳ (E-T46) | `AdPublicResource` allow-list سخت‌گیرانه — مقایسه کلید‌به‌کلید: بدون `contact_phone`/`user_id`/`admin_note`/`reject_reason_*`؛ تصاویر و `user_type` (از قرارداد Identity) شامل | E-T46 | ✅ | `AdPublicResource` |
| E §۱۳.۲ (E-T47) | کاربر عادی به همهٔ مسیرهای ادمین ۴۰۳ می‌گیرد و هیچ معادل HTTP برای پاک‌سازی وجود ندارد | E-T47 | ✅ | `AdPurgeMaintenanceTest` |
| E §۱۳.۲ (E-T48) | scope عمومی `Ad::public()` فقط active است: draft/pending/rejected در هیچ پرس‌وجوی عمومی نیستند | E-T48 | ✅ | `Ad::scopePublic` |
| E §۱۰ گزارش SLA | `ads:pending-sla-report` شمارش manual pending قدیمی‌تر از ۴۸ ساعت برای کارت داشبورد C | — | ✅ | `PendingSlaReportCommand` |
| قاعدهٔ معماری | forceDelete فقط در purgerهای مجاز — `AdPurger` (purger مستند E) به allowlist معماری اضافه شد | — | ✅ | `ArchitectureTest` |

## اسلایس S8 (ماژول آگهی — ادمینِ بررسی و مدیریت آگهی: US-C-05/C-06، C-T12/18/19/22/23/24)

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| C §۵.۴/§۸.۴ (C-T19) | `review_claims`: قفل نرم ۱۰ دقیقه‌ای per-ad؛ بازکردن صفحهٔ بررسی = ادعا؛ ادمین دوم پیام «در حال بررسی» می‌بیند و approve/reject او ۴۰۳ است؛ انقضای ادعا (بک‌دیت) آزاد می‌کند؛ مالک ادعا می‌تواند آزاد کند؛ تصمیم نهایی ادعا را پاک می‌کند | C-T19 | ✅ | migration `review_claims`، `AdAdminService::claim/release`، `AdminAdReviewController` |
| C §۱۰.۱ (C-T22) | دوبار کلیک روی رد = یک انتقال، یک ردیف تاریخچه، یک لاگ `ad.status_changed` (ادمپوتنت در `AdAdminService`)؛ بعد از تصمیم ادعا آزاد می‌شود | C-T22 | ✅ | `AdAdminService::approve/reject` |
| C §۱۰.۱/§۸.۲ (C-T24) | رد بدون دلیل عمومی رد می‌شود (validation)؛ دلیل عمومی در `reject_reason_public`، داخلی فقط در DB؛ صفحهٔ کاربر (پیش‌نمایش) دلیل عمومی را نشان می‌دهد و دلیل داخلی هرگز | C-T24 | ✅ | `AdAdminService::reject`، `preview.blade.php` |
| C-T12 | نقش observer (فقط `ads.view/view_private`): فهرست و جزئیات آگهی را می‌بیند؛ صف بررسی و همهٔ عمل‌های تغییردهنده (approve/reject/suspend/edit) ۴۰۳؛ هیچ تغییری نمی‌ماند | C-T12 | ✅ | `AdminAdModerationTest` |
| C §۸.۳ (C-T18) | متن آگهی حاوی `<script>` در صفحهٔ ادمین escape می‌شود و اجرا نمی‌شود | C-T18 | ✅ | نماهای `admin/ads/*` (خروجی استاندارد `{{ }}`) |
| C §۱۰.۲ (C-T23) | معماری: کد ماژول C هیچ‌گاه مستقیم آگهی را update نمی‌کند — نوشتن فقط از `AdAdminService` (تست معماری اضافه شد) و خواندن از `AdAdminQuery` (بدون import مدل Ads در ماژول Admin) | C-T23 | ✅ | `ArchitectureTest`، `AdAdminService`، `AdAdminQuery` |
| C §۱۰.۲ ویرایش ادمین | فیلدهای آزاد با `ads.edit` + دلیل کوتاه اجباری؛ row_version کهنه رد؛ اعتبارسنجی کامل E §۷ دور زده نمی‌شود (فرم ادمین روی مقادیر فعلی ردیف اعمال می‌شود)؛ revision نوع `admin_edit` + لاگ `ad.edited` (meta: fields + reason)؛ فیلدهای قفل (برند/مدل/سال/وضعیت صفر) فقط با مجوز ★ `ads.edit_locked` (مالک) — تلاشِ مدیر بدون مجوز بی‌اثر | — | ✅ | `AdAdminService::edit`، `admin/ads/edit.blade.php` |
| C §۱۰.۲ (T10/T11) | تعلیق با دلیل عمومی+داخلی → anchor ثبت و رویداد visibility؛ رفع تعلیق → فعال با `expires_at` حفظ‌شده | — | ✅ | `AdAdminService::suspend/unsuspend` |
| C-T31 | نقشهٔ مسیرهای ادمین (gate scan) با ۱۰ مسیر جدید آگهی به‌روز شد؛ همه زیر `admin.permission` مناسب (ads.view/review/edit/suspend) | C-T31 | ✅ | `routes/admin.php`، `AdminRolesTest` |

## اسلایس S7 (ماژول آگهی — انقضا، تمدید، نردبان، تاریخچه: US-E-11/E-12/E-13/E-16/E-21)

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| E §۱۰ (E-T35) | `ads:expire` فقط آگهی‌های `active` سررسیدشده را منقضی می‌کند؛ `ended_at = expires_at`، anchor = expires_at (§۱۱.۱)؛ سقف ۵۰۰؛ هر ردیف در تراکنش جدا با بازبینی وضعیت زیر قفل؛ اجرای دوباره هیچ تغییرِ اضافه نمی‌دهد؛ pending/draft/آگهی آینده دست‌نخورده | E-T35 | ✅ | `app/Modules/Ads/Console/AdExpireCommand.php`، `tests/Feature/Ads/AdExpireRenewBumpTest.php` |
| E §۸.۲ (E-T36) | هر پیش‌شرط تمدید پیام مستند خودش را دارد: فقط expired، پنجره‌ی `ended_at + ads.renew.window_days`، سقف `ads.renew.max_times` (۰ = بی‌سقف [فرض])، `checkLimits($user, $ad, 'renew')`؛ خروج از مهلت → رد بدون تغییر `renewed_count` | E-T36 | ✅ | `tests/Feature/Ads/AdExpireRenewBumpTest.php` |
| E §۸.۲ (E-T37) | تمدید معتبر = T7 کامل با rule `RENEW`: `pending_review`/`review_mode`/`pending_since`، `ended_at=null`، anchor=null، `renewed_count++`؛ لاگ `ad.renewed`؛ رویداد `AdPendingReview(reason=renew)` پس از commit؛ پس از تأیید، `expires_at = now + active_days` (عمر تازه) | E-T37 | ✅ | `AdExpireRenewBumpTest` |
| E §۸.۳ (E-T38) | نردبان: سهمیه‌ها بر پایه‌ی **روز تقویمی تهران** (per_ad/per_user) زیر قفل ردیف آگهی شمرده می‌شوند؛ شکست = پیام مستند؛ نردبان دوم در همان روز تهران رد، بعد از نیمه‌شب تهران باز؛ `expires_at` هرگز تغییر نمی‌کند؛ درج `ad_bumps` + لاگ `ad.bumped` + رویداد `AdBumped`؛ مقدار ۰ سهمیه = بی‌سقف [فرض] | E-T38 | ✅ | `AdExpireRenewBumpTest` |
| E §۸.۳ (E-T39) | نردبان آگهی غیر active رد (expired/pending/rejected/draft) بدون درج سطر | E-T39 | ✅ | `AdExpireRenewBumpTest` |
| E §۱۱.۲ (E-T41) | `AdHistoryQuery::forUser`: با `withTrashed()`؛ وضعیت‌های جاری همیشه، غیرفعال‌ها فقط تا `retention.user_view_months` (cutoff از TehranClock)؛ آگهی بایگانیِ ۷ ماهه در پنل دیده نمی‌شود ولی در دیتابیس هست؛ دامنه‌ی سخت به کاربر | E-T41 | ✅ | `app/Modules/Ads/Support/AdHistoryQuery.php`، `tests/Feature/Ads/AdHistoryQueryTest.php` |
| E §۱۳.۱ | دو مسیر جدید: `POST /panel/ads/{ad}/renew` و `POST /panel/ads/{ad}/bump` با مالکیت‌محور binding (آگهی دیگران ۴۰۴) | — | ✅ | `routes/web.php` |
| رابط کاربری §۸.۲/§۸.۳ | دکمه‌های «تمدید آگهی» (expired) و «نردبان» (active) موقتاً روی صفحه پیش‌نمایش؛ خانه‌ی مستند آن‌ها ردیف فهرست آگهی‌های من است و با ماژول J جابه‌جا می‌شود (با گزارش) | — | ✅ | `resources/views/panel/ads/preview.blade.php` |

## اسلایس S5 (ماژول آگهی — تصاویر: US-E-03/E-04/E-24)

| استوری/فلو | معیار پذیرش | تست‌ها | وضعیت | فایل |
|---|---|---|---|---|
| E §۹.۱ گام ۳ (E-T27/SEC-T41) | نوع واقعی با finfo؛ فقط jpg/png/webp؛ shell-as-jpg و svg/html/phtml رد؛ WebP بدون decode سرور رد و JPEG کار می‌کند | E-T27/SEC-T41 | ✅ | `tests/Feature/Ads/AdImageUploadTest.php` |
| E §۹.۱ گام ۵ (E-T28/SEC-T44) | decode و re-encode کامل؛ چرخش EXIF قبل از حذف فراداده؛ خروجی بدون EXIF/GPS/XMP؛ بدون encode وبی → JPEG (گام ۷)؛ چرخش معکوس ابعاد | E-T28/SEC-T44 | ✅ | `AdImageUploadTest` + آزمایش هر ۸ جهت‌گیری (اسکریپت خارج از مخزن) |
| E §۹.۱ گام ۴ (E-T29/SEC-T43) | سقف پیکسل قبل از decode؛ سرصفحه دروغین ۸۰۰۰×۸۰۰۰ و بمب پیکسل بدون جهش حافظه رد؛ دقیقاً ۱۶MP پذیرفته و به ۱۶۰۰ کوچک می‌شود | E-T29/SEC-T43 | ✅ | `AdImageUploadTest` |
| E §۹.۱ گام ۴ (E-T30) | حداقل ابعاد ۶40×480 طبق تنظیمات؛ PNG واقعی → WebP ذخیره می‌شود | E-T30 | ✅ | `AdImageUploadTest` |
| E §۹.۱ گام‌های ۸..۱۱ (E-T31) | نام تصادفی `ads/{yy}/{mm}/{40hex}.webp` + `_m`(800)/`_t`(400)؛ هرگز upscale؛ sha256/size/position=max+1؛ یک لاگ `ad.image_added` به‌ازای هر تصویر فقط با image_id | E-T31 | ✅ | `AdImageUploadTest` |
| E §۹.۱ گام ۱ (SEC-T42) | هر `UPLOAD_ERR_*` → پیام مستند اندازه؛ سقف max_mb شامل خود حد؛ نام کلاینت فقط برای نمایش، هرگز مسیر ذخیره (نام میزبان/فارسی/NUL/double-ext) | SEC-T42 | ✅ | `AdImageUploadTest` |
| SEC-T39/SEC-T40 | polyglot با payload PHP → ذخیره به‌صورت fresh WebP بدون payload؛ برآورد حافظه ۸B/px + فایل + ۳۲MiB؛ raise موقت با سقف ۵۱۲MiB [فرض] و بازگردانی حد | SEC-T39/SEC-T40 | ✅ | `AdImageUploadTest`، `tests/Unit/Ads/ImageMemoryTest.php` |
| E §۹.۲/§۱۳.۱ (E-T24/E-T51) | تصاویر فقط در draft/rejected/active تغییر می‌کنند؛ pending_review و چهار وضعیت فهرستی 403؛ آگهی حذف‌شده مالک 403 (با withTrashed)؛ آگهی دیگران 404 | E-T24/E-T51 | ✅ | `tests/Feature/Ads/AdImagePolicyTest.php` |
| E §۹.۱ گام ۱۰ (E-T32 ترتیبی) | سقف `ads.max_images` و تخصیص position داخل تراکنش با قفل ردیف آگهی؛ فایل‌های مازاد یکی‌یکی رد؛ فایل بدون ردیف ذخیره نمی‌ماند | E-T32 | ✅ | `AdImagePolicyTest` |
| E §۹.۲ (E-T33) | کف `ads.min_images` فقط آگهی active را می‌بندد؛ رد = هیچ تغییر (ردیف/تاریخچه/نسخه/row_version)؛ draft زیر کف آزاد است (submit می‌بندد) | E-T33 | ✅ | `AdImagePolicyTest` |
| E §۹.۲ | حذف: soft delete + بازشماری ۱..n + فایل تا purge می‌ماند؛ حذف دوباره/شناسه بیگانه 404؛ ترتیب: دقیقاً همان مجموعه تصاویر زنده؛ ترتیب بدون تغییر → «تغییری وجود ندارد» (§۸.۱ گام ۳) | — | ✅ | `AdImagePolicyTest` |
| E §۱۳.۱ (SEC-T45) | `throttle:ads-upload` سه‌۰/ساعت per owner؛ مهمان قبل از رسیدن به مسیرها به login می‌رود | SEC-T45 | ✅ | `AdImagePolicyTest` |
| E §۸.۱ (E-T23 تصاویر) | ویرایش تصاویر آگهی منتشرشده = یک نشست ویرایش: revision(قبل از تغییر + image_ids) → T12 با rule `EDIT` → لاگ `ad.edited` (نام فیلدها) → رویدادها پس از commit؛ expires_at و first/last_* دست‌نخورده؛ تغییر بدون اثر → بدون بازبینی؛ rejected بدون revision و بازبینی | E-T23 | ✅ | `tests/Feature/Ads/AdImageEditReviewTest.php` |
| E §۹.۱ (rollback) | خطای پایگاه‌داده داخل تراکنش → QueryException بدون بلعیدن؛ فایل‌های همین تلاش حذف؛ T12 هم rollback | — | ✅ | `AdImageUploadTest` |
| E §۹.۱ گام ۱۰ (E-T32/E-T33 هم‌زمانی) | نیمه قفل‌گذاری روی MySQL واقعی: ۸ آپلود موازی برای ۵ جای خالی → دقیقاً ۵ ردیف positionهای ۱..۵ و ۵ لاگ؛ آخرین جای خالی فقط به یکی؛ حذف موازی با کف → دقیقاً یک حذف و یک T12؛ آپلود+ترتیب موازی → positionهای یکتا. **فقط روی MySQL** با `scripts/run-mysql-tests.sh` (sqlite قفل ردیف ندارد؛ skip ممنوع؛ migrate:fresh فقط روی `car_platform_test`) | E-T32/E-T33 | ✅ | `tests/Concurrency/Ads/AdImageConcurrencyTest.php` |
| E §۹.۳ (E-T34/SEC-T41) | `ads:check-env`: ۱۱ بررسی (GD/WebP encode/decode/EXIF/memory_limit در برابر سقف پیکسل/upload_max_filesize/post_max_size/max_file_uploads/دیسک media/.htaccess بایت‌به‌بایت/پروب اجرای PHP)؛ هر FAIL → exit 1؛ WARN نمی‌بندد؛ فایل پروب در هر حال حذف می‌شود | E-T34/SEC-T41 | ✅ | `tests/Feature/Ads/AdImageCheckEnvTest.php` |
| رابط کاربری §۹ | صفحات edit/preview بخش تصاویر دارند (آپلود چندفایلی، حذف، جابه‌جایی بالا/پایین با PATCH ids[])؛ فرم‌ها فقط وقتی سرویس وضعیت را قابل ویرایش می‌داند؛ خروجی Blade فقط escaped و بدون متن فارسی | — | ✅ | `resources/views/panel/ads/_images.blade.php` |

**یادداشت اجرا (S5):** سوئیت تصاویر و سوئیت کامل (۳۲۸ تست) روی sqlite سبز؛ چهار تست هم‌زمانی روی MariaDB محلی با دیتابیس دورریز `car_platform_test` اجرا شد (۴/۴ سبز؛ `migrate:fresh` فقط روی همین دیتابیس آزمایشی). پنج بررسی جهش: حذف gate finfo، حذف سقف پیکسل، شکستن مالکیت (هر دو لایه کنترلر+سرویس)، حذف کف min_images و حذف قفل ردیف — هر پنج مورد تست مرتبط را قرمز کرد و بازگردانی شد. آزمایش چرخش EXIF برای هر ۸ جهت (۱..۸) با فیکسچر مصنوعی چهارگوشه‌رنگ، نگاشت گوشه‌ها را تأیید کرد (E-T28 فقط جهت ۶ را پوشش می‌دهد).

## وضعیت اسلایس S3b

| مورد | وضعیت |
|---|---|
| US-C-15 حساب من | ✅ نشست‌ها + تاریخچه ورود + کدهای بازیابی با Re-auth + خروج از بقیه؛ میدل‌ور `admin.must_change` |
| US-C-14 مدیریت ادمین‌ها | ✅ ساخت/نقش/غیرفعال/فعال/ریست 2FA/خروج نشست‌ها؛ حفاظ‌های مالک |
| US-C-13 لاگ حسابرسی | ✅ نمایشگر فقط‌خواندنی + بنر زنجیره (Core: AuditQuery + ChainStatus) |
| US-C-11 تنظیمات سایت | ✅ گروه‌بندی + بازه + دلیل + Re-auth حساس + تاریخچه |
| US-C-09 کاربران | ✅ فهرست/پرونده/خط زمانی/یادداشت؛ Identity: قرارداد `UserDirectory` + `UserRecord` + `UserAdminQuery` |
| US-C-10 تعلیق/مسدودی | ✅ ماتریس B7 در `UserAdminService` + رویدادهای `UserStatusChanged`/`UserTypeChanged`؛ ستون `status_reason_public` [فرض B7] |
| US-C-06 خانه | ✅ کارت‌های مجاز نقش + کش ۶۰ ثانیه + منوی اسکلت |
| کارت‌های آگهی/نظرات/گزارش‌ها در خانه | ⬜ با ماژول‌های E/P/K (اسلایس‌های بعدی) |
| خروجی لاگ (audit.export ★) و افشای IP (§۱۱) | ⬜ اسلایس‌های بعدی (C-17/C-26) |
| ماتریس کامل C-T11 برای مجوزهای آگهی | ⬜ با اسلایس S8 (صفحات آگهی) |

## وضعیت اسلایس S3

| مورد | وضعیت |
|---|---|
| US-B-05 (خروج) | ✅ زودتر از موعد (اولین آیتم S3) |
| US-B-06 (پروفایل) | ✅ GET/PUT `/account/profile` + B-T28/B-T30 |
| US-B-08/US-B-09 (وضعیت حساب، خروج از دستگاه‌های دیگر) | ✅ `user.active` میدل‌ور + `/account/sessions/logout-others` |
| US-C-01..C-05 (احراز و نقش ادمین) | ✅ create-owner + ورود رمز+2FA + نشست جدا + کاتالوگ مجوز و نقش‌های سیستم |
| صفحات محتوایی داشبورد | ✅ اسلایس S3b — خانه، کاربران، تعلیق/مسدودی، تنظیمات، لاگ، ادمین‌ها، حساب من (جزئیات جدول S3b) |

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
| `gitleaks` | ✅ v8.30.1 روی کل تاریخچه (۵۷ کامیت): بدون تراشه؛ ۵ false positive مستند در `.gitleaksignore` — پسورد قلابیِ فیکسچر تست‌های C و secret استاندارد RFC 6238 Appendix B در تست TOTP |
| MariaDB (محلی، مسیر deb) | ✅ migrate:fresh + seeder + دود تست سرویس‌ها روی MariaDB 10.11 موفق؛ تست‌های هم‌زمانی از اسلایس‌های بعدی روی MySQL اجرا می‌شوند |
| `.env` محلی | ✅ از قرارداد `.env.example` بازسازی شد (اسکلت خام لاراول جای آن مانده بود)؛ pepperهای dev تولید شد |
