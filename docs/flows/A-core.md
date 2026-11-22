# بخش A: هسته (Core): مشخصات تفصیلی

> نسخه سند: 2.0 (سطح پیاده‌سازی) | وابستگی: ندارد | مصرف‌کننده: همه بخش‌ها
> علامت **[فرض]** یعنی تصمیمی است که من گرفته‌ام و باید تأیید یا اصلاح شود.
> علامت **[حقوقی]** یعنی با وکیل نهایی شود.
> ایجنت: هر چیزی که در این سند «ممنوع» است را نساز و هر ابهامی دیدی، قبل از کد بپرس.

---

## ۱. هدف و مرز

**هست:** تنظیمات تایپ‌دار، لاگ حسابرسی با زنجیره هش، نسخه‌بندی شرایط/حریم خصوصی، ابزارهای نرمال‌سازی متن فارسی، زمینه درخواست (IP/شناسه درخواست)، هدرهای امنیتی، قراردادهای فنی مشترک.
**نیست:** هیچ منطق کاربر، آگهی، ادمین، پرداخت. رابط پنل تنظیمات (بخش C).

---

## ۲. قراردادهای فنی (برای همه بخش‌ها الزام‌آور)

| موضوع | قاعده |
|---|---|
| نسخه‌ها | PHP ≥ 8.2، Laravel نسخه پایدار فعلی، MySQL 8 با `utf8mb4` و collation `utf8mb4_unicode_ci` |
| زمان | ذخیره در UTC با `datetime(6)` برای لاگ‌ها و `datetime` برای بقیه. نمایش: Asia/Tehran و تقویم شمسی فقط در لایه نمایش (Blade/Resource). منطق (انقضا، سقف روزانه) با **روز تقویمی تهران** محاسبه می‌شود؛ تبدیل در یک کلاس `TehranClock` متمرکز |
| پول | واحد: **تومان**، نوع `unsignedBigInteger`. هرگز float |
| شناسه‌ها | کلید اصلی `unsignedBigInteger` auto-increment. برای نمایش عمومی کاربران: `public_id` از نوع ULID (شناسه ترتیبی کاربر هرگز در URL عمومی نیاید). شناسه آگهی در URL عمومی مجاز است |
| Enum | با PHP backed Enum (`string`). ستون دیتابیس `string(32)` + CHECK در سطح برنامه، نه ENUM مای‌اس‌کیو‌ال (تغییرش مهاجرت سنگین می‌خواهد) |
| حذف | فقط `SoftDeletes`. هیچ `forceDelete()` خارج از کلاس‌های Purger بخش L ممنوع است (تست معماری، بند ۱۱) |
| تراکنش | هر عملیاتی که بیش از یک جدول را تغییر می‌دهد در `DB::transaction` با `attempts=3` |
| هم‌زمانی | تغییر وضعیت با `lockForUpdate()` روی ردیف یا UPDATE شرطی (`WHERE status = :from`) |
| ایدمپوتنسی | هر Job و هر دستور Artisan زمان‌بندی‌شده باید با اجرای دوباره، نتیجه تکراری نسازد |
| زبان | متن‌های کاربر در `lang/fa/*.php`. هیچ متن فارسی داخل کد/کنترلر |
| لاگ برنامه | کانال `daily`، نگهداری ۱۴ روز، بدون داده شخصی (شماره کامل، OTP، متن آگهی). جدا از `audit_logs` |
| خطا | `APP_DEBUG=false` در تولید؛ صفحه ۴۰۴/۴۱۰/۴۲۹/۵۰۰ فارسی و بدون جزئیات فنی |
| پکیج‌ها | فقط پکیج‌های شناخته‌شده؛ هر پکیج جدید با دلیل در `docs/decisions/` ثبت شود |

### ساختار پوشه
```
app/
  Modules/
    Core/        (این بخش)  Models, Services, Support, Http/Middleware, Console
    Identity/    (B)
    Ads/         (E)
    ...
  Support/       (فقط کلاس‌های کاملاً عمومی بدون منطق کسب‌وکار)
database/migrations/   پیشوند با کد بخش: 2025_xx_xx_000001_a_create_settings_table.php
lang/fa/
docs/flows/  docs/decisions/
tests/Feature/<Module>/  tests/Unit/<Module>/  tests/Architecture/
```
**قاعده مرز:** `Ads` نمی‌تواند کلاس Eloquent مدل `Identity` را `new` کند یا در جدولش بنویسد؛ فقط از `Contracts` عمومی آن (مثل `UserDirectory` یا Policy) استفاده می‌کند. تست معماری این را بررسی می‌کند.

---

## ۳. ابزارهای نرمال‌سازی (کلاس `Core\Support\Normalizer`)

همه ورودی‌های متنی کاربر **قبل از اعتبارسنجی** نرمال می‌شوند.

| متد | رفتار |
|---|---|
| `digits(string)` | ارقام فارسی `۰-۹` و عربی `٠-٩` → `0-9` |
| `letters(string)` | `ي`→`ی`، `ك`→`ک`، `ۀ`→`ه` (فقط در جستجو/مقایسه، نه نمایش)، حذف کشیده `ـ`، حذف علامت‌های جهت (U+200E, U+200F, U+202A–U+202E, U+2066–U+2069) |
| `whitespace(string)` | تبدیل فاصله‌های غیراستاندارد به فاصله معمولی، فشرده‌سازی فاصله‌های پشت‌سرهم، حذف فاصله ابتدا/انتها، حداکثر ۲ خط خالی متوالی |
| `phone(string)` | بند ۳.۱ |
| `number(string)` | حذف `,` `٬` `،` و فاصله از اعداد، ارقام فارسی → انگلیسی، رد مقدار غیرعددی (برمی‌گرداند `null`) |
| `searchKey(string)` | `digits + letters + whitespace` و حذف نیم‌فاصله ZWNJ و lower-case برای حروف لاتین (برای تشخیص تکراری/ممنوعه) |

### ۳.۱ نرمال‌سازی شماره موبایل ایران
الگوریتم به ترتیب:
1. `digits()`؛ حذف همه نویسه‌های غیررقمی به‌جز `+` در ابتدا (فاصله، خط تیره، نقطه، پرانتز، ZWNJ، علامت جهت).
2. اگر با `+98` یا `0098` شروع شد → حذف آن و افزودن `0` ابتدای شماره.
3. اگر با `98` شروع شد و طول ۱۲ بود → `0` + باقی.
4. اگر با `9` شروع شد و طول ۱۰ بود → `0` ابتدا.
5. نتیجه معتبر است اگر با regex `^09[0-9]{9}$` مطابقت کند؛ در غیر این صورت `null`.

| ورودی | خروجی |
|---|---|
| `۰۹۱۲۳۴۵۶۷۸۹` | `09123456789` |
| `+98 912 345 6789` | `09123456789` |
| `0098-912-345-6789` | `09123456789` |
| `9123456789` | `09123456789` |
| `98(912)3456789` | `09123456789` |
| `021-12345678` | `null` |
| `0912345678` (۱۰ رقم) | `null` |
| `091234567890` (۱۲ رقم) | `null` |
| `abc` | `null` |

**ماسک نمایش:** `0912***6789` (۴ رقم اول + `***` + ۴ رقم آخر). تابع `Phone::mask()`.

---

## ۴. تنظیمات (`settings`)

### ۴.۱ طراحی
تنظیمات یک **رجیستری تایپ‌دار در کد** (`SettingKey` / آرایه تعریف) است؛ دیتابیس فقط مقدار «override» را نگه می‌دارد. کلید ناشناخته نوشتنی نیست. این کار از خطای تایپی و مقدار بی‌معنی جلوگیری می‌کند.

### ۴.۲ جدول‌ها

**`settings`**
| ستون | نوع | قید | توضیح |
|---|---|---|---|
| key | string(100) | PK | مثل `otp.expire_seconds` |
| value | json | not null | مقدار خام |
| updated_by_admin_id | unsignedBigInteger | null | |
| updated_at | datetime | | |

**`settings_history`** (فقط‌افزودنی)
| ستون | نوع |
|---|---|
| id | bigint PK |
| key | string(100), index |
| old_value | json null |
| new_value | json |
| changed_by_admin_id | unsignedBigInteger null (null = seeder/سیستم) |
| reason | string(500) not null |
| changed_at | datetime(6) |

### ۴.۳ تعریف هر کلید در رجیستری
`key, type(int|bool|string|json|enum), default, min, max, group, label_fa, description_fa, sensitive(bool), requires_second_confirm(bool)`

### ۴.۴ رجیستری اولیه (همه باید seed/تعریف شوند)

**OTP و ورود (B)**
| کلید | نوع | پیش‌فرض | حداقل | حداکثر | توضیح |
|---|---|---|---|---|---|
| `otp.expire_seconds` | int | 120 | 60 | 600 | |
| `otp.resend_cooldown_seconds` | int | 60 | 30 | 300 | |
| `otp.max_attempts_per_code` | int | 5 | 3 | 10 | |
| `otp.max_send_per_phone_per_hour` | int | 3 | 1 | 10 | |
| `otp.max_send_per_ip_per_minute` | int | 5 | 1 | 20 | |
| `otp.max_send_per_ip_per_day` | int | 30 | 5 | 200 | |
| `otp.global_max_send_per_hour` | int | 300 | 10 | 5000 | سقف کل پیامک (مقابله با سوءاستفاده هزینه‌ای) |
| `otp.phone_fail_lock_threshold` | int | 10 | 5 | 50 | تعداد خطای تأیید در ساعت |
| `otp.phone_lock_minutes` | int | 60 | 5 | 1440 | |
| `otp.ip_fail_lock_threshold` | int | 20 | 5 | 100 | |
| `otp.ip_lock_minutes` | int | 60 | 5 | 1440 | |
| `auth.session_days` | int | 14 | 1 | 60 | انقضای نشست با تمدید فعالیت |

**آگهی (E)**
| کلید | نوع | پیش‌فرض | حداقل | حداکثر |
|---|---|---|---|---|
| `ads.active_days` | int | 30 | 7 | 90 |
| `ads.draft_ttl_days` | int | 30 | 7 | 180 |
| `ads.min_images` | int | 3 **[فرض]** | 0 | 5 |
| `ads.max_images` | int | 10 | 1 | 20 |
| `ads.image.max_mb` | int | 4 | 1 | 10 |
| `ads.image.max_pixels` | int | 16000000 | 1000000 | 50000000 |
| `ads.image.min_width` | int | 640 | 200 | 2000 |
| `ads.image.min_height` | int | 480 | 200 | 2000 |
| `ads.image.max_output_width` | int | 1600 | 800 | 3000 |
| `ads.image.webp_quality` | int | 80 | 50 | 95 |
| `ads.description.min_chars` | int | 20 | 0 | 200 |
| `ads.description.max_chars` | int | 2000 | 200 | 5000 |
| `ads.price.min` | int | 10000000 | 0 | — |
| `ads.price.max` | int | 100000000000 | — | — |
| `ads.mileage.max` | int | 2000000 | 100000 | 5000000 |
| `ads.moderation_mode` | enum | `auto_then_manual` | | | مقادیر: `auto_then_manual` (Job هر دقیقه + صف دستی برای مشکوک‌ها) / `manual_only` |
| `ads.auto_review_max_minutes` | int | 15 | 5 | 120 | حداکثر انتظار در صف خودکار پیش از انتقال به صف دستی |
| `ads.bump.per_ad_per_day` | int | 1 | 0 | 10 |
| `ads.bump.per_user_per_day` | int | 5 | 0 | 100 |
| `ads.renew.window_days` | int | 30 | 0 | 365 |
| `ads.renew.max_times` | int | 0 (نامحدود) | 0 | 100 |

**نگهداری (L)**
| کلید | نوع | پیش‌فرض | حداقل | حداکثر | نکته |
|---|---|---|---|---|---|
| `retention.user_view_months` | int | 6 | 1 | 24 | نمایش در پنل کاربر |
| `retention.server_months` | int | 12 | 6 | 36 | **[حقوقی]** سایر داده‌ها (پیام‌ها، کاربر)؛ حذف نهایی کاربر فقط پس از حذف نهایی آگهی‌هایش |
| `retention.ads_server_months` | int | **24** | 12 | 60 | **[حقوقی]** حذف نهایی آگهی (رکورد، تصاویر، آمار) |
| `retention.personal_image_days` | int | 30 | 7 | 365 | **[حقوقی]** پاک‌سازی فیزیکی تصاویر آگهی غیرفعال کاربر شخصی |
| `retention.audit_months` | int | **24** | 12 | 60 | **[حقوقی]** |
| `retention.otp_hours` | int | 24 | 1 | 168 | حذف ردیف‌های OTP قدیمی |

**پرداخت و رتبه (M/H؛ فعلاً فقط تعریف)**
| کلید | نوع | پیش‌فرض | توضیح |
|---|---|---|---|
| `payments.enabled` | bool | false | `requires_second_confirm=true`؛ تا اینماد خاموش |
| `rank.weight.package` | int | 0 | تا پولی‌شدن صفر |
| `rank.weight.verified` | int | 100 **[فرض]** | طبق H |
| `rank.weight.freshness_halflife_hours` | int | 72 **[فرض]** | طبق H |

**محدودیت نوع کاربر (F؛ مقدار اولیه)** `limits.daily.<type>`, `limits.active.<type>`, `limits.min_interval_seconds.<type>`، برای `<type>` ∈ `personal|showroom|dealership|broker`. پیش‌فرض‌ها در سند F نهایی می‌شود؛ تا آن موقع: personal 2/3، showroom 20/200، dealership 20/200، broker 5/20 **[فرض، قطعاً بازنگری شود]**.

### ۴.۵ مسیر خواندن
`Settings::get(string $key)`: ۱) اعتبار کلید در رجیستری (کلید ناشناخته → استثنا در local/test، در production لاگ هشدار و پیش‌فرض) ۲) کش `settings.all` (یک آرایه کامل، TTL ۱ ساعت، درایور file/database) ۳) اگر override نبود → پیش‌فرض رجیستری ۴) cast به نوع تعریف‌شده.

### ۴.۶ مسیر نوشتن (`Settings::set(key, value, adminId, reason)`)
1. فقط از Service (هیچ مسیر مستقیم Eloquent). 2. کلید در رجیستری باشد. 3. cast و بررسی `min/max/enum`. 4. `reason` اجباری (حداقل ۱۰ نویسه). 5. اگر `requires_second_confirm` → فقط نقش «مالک» و تأیید رمز مجدد (در C). 6. در تراکنش: upsert در `settings` + درج `settings_history` + `AuditLogger` (`settings.changed`، critical). 7. پاک‌کردن کش.
مقدار قدیم و جدید در `meta` لاگ می‌آید؛ برای `sensitive=true` فقط «تغییر کرد».

---

## ۵. لاگ حسابرسی (`audit_logs`)

### ۵.۱ جدول
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint unsigned PK | |
| occurred_at | datetime(6) | UTC |
| request_id | char(26) null | ULID همان درخواست (برای همبستگی) |
| event_type | string(64) | بند ۵.۳ |
| actor_type | string(16) | `user` / `admin` / `system` / `guest` |
| actor_id | unsigned bigint null | |
| subject_type | string(32) null | `user`, `ad`, `report`, `setting`, ... |
| subject_id | unsigned bigint null | |
| ip | string(45) null | IPv4/IPv6 |
| user_agent | string(255) null | بریده‌شده |
| meta | json null | فقط داده غیرحساس (بند ۵.۵) |
| prev_hash | char(64) | هش ردیف قبلی |
| row_hash | char(64) | بند ۵.۴ |

ایندکس‌ها: `(subject_type, subject_id, occurred_at)`، `(actor_type, actor_id, occurred_at)`، `(event_type, occurred_at)`، `(occurred_at)`، `(request_id)`.

**`audit_chain_head`** (یک ردیف): `id=1`, `last_id`, `last_hash`, `updated_at`.
**`audit_chain_checkpoints`**: `id`, `last_pruned_id`, `last_pruned_hash`, `pruned_at`.

### ۵.۲ API
```php
AuditLogger::record(
  string $event,            // از فهرست مجاز
  ?Actor $actor = null,     // پیش‌فرض: کاربر/ادمین جاری یا system
  ?Subject $subject = null, // ['ad', 123]
  array $meta = [],
  bool $critical = null     // پیش‌فرض از کاتالوگ
): void
```
- `event` که در کاتالوگ نباشد → استثنا (در test) / لاگ خطا (در production).
- IP، UA، `request_id` از `RequestContext` گرفته می‌شود (بند ۸).

### ۵.۳ کاتالوگ رویدادها (اولیه)
ستون «بحرانی»: اگر ثبت لاگ شکست بخورد، **خود عملیات هم لغو می‌شود** (fail-closed). غیربحرانی: خطا به `audit_fallback` (فایل) نوشته می‌شود و عملیات ادامه می‌یابد.

| event_type | actor | subject | بحرانی | کلیدهای مجاز `meta` |
|---|---|---|---|---|
| `settings.changed` | admin | setting:key | بله | key, old, new, reason |
| `terms.published` | admin | terms_document | بله | type, version, requires_reacceptance |
| `terms.accepted` | user | terms_document | بله | type, version, body_sha256 |
| `otp.sent` | guest | — | خیر | phone_hash (HMAC)، channel |
| `otp.verify_failed` | guest | — | خیر | phone_hash, attempts_left |
| `otp.locked` | guest | — | خیر | phone_hash/ip, reason, until |
| `otp.global_limit_hit` | system | — | خیر | count |
| `user.registered` | user | user | بله | type |
| `user.login` | user | user | خیر | — |
| `user.logout` | user | user | خیر | — |
| `user.profile_updated` | user | user | خیر | fields (فقط نام فیلدها) |
| `user.status_changed` | admin/system | user | بله | from, to, reason |
| `user.type_changed` | admin | user | بله | from, to, reason |
| `ad.created` | user | ad | خیر | — |
| `ad.submitted` | user | ad | خیر | decision |
| `ad.status_changed` | user/admin/system | ad | بله (برای to ∈ active/suspended/rejected) | from, to, reason, rule |
| `ad.edited` | user/admin | ad | خیر | fields |
| `ad.bumped` | user | ad | خیر | — |
| `ad.renewed` | user | ad | خیر | — |
| `ad.image_added` / `ad.image_removed` | user | ad | خیر | image_id |
| `ad.purged` | system | ad | بله | — |
| `admin.viewed_user` | admin | user | بله | legal_request_id? |
| `admin.viewed_ad_private` | admin | ad | خیر | — |

(بخش‌های K، L، I کاتالوگ خود را اضافه می‌کنند؛ رویداد بدون ورود در کاتالوگ مجاز نیست.)

### ۵.۴ زنجیره هش (ضدتغییر)
چون روی هاست اشتراکی قفل دیتابیس ممکن نیست، تغییر لاگ را **قابل‌کشف** می‌کنیم:
```
row_hash = sha256( prev_hash | id | occurred_at | event_type | actor_type | actor_id |
                   subject_type | subject_id | ip | canonical_json(meta) )
```
- `canonical_json`: کلیدها مرتب، بدون فاصله، UTF-8 بدون escape یونیکد.
- نوشتن: داخل تراکنش، `SELECT ... FROM audit_chain_head WHERE id=1 FOR UPDATE`، درج ردیف، به‌روزرسانی head.
- اگر قفل بیش از ۲ ثانیه منتظر ماند: رویداد غیربحرانی به `audit_fallback` می‌رود و دستور `audit:replay` بعداً وارد می‌کند؛ رویداد بحرانی خطا می‌دهد.
- دستور `audit:verify` (روزانه، Cron) زنجیره را از آخرین checkpoint بازمحاسبه می‌کند. هر ناهماهنگی: لاگ برنامه سطح `critical` + ایمیل/پیامک به مالک.
- **توجه:** این روش با دسترسی کامل مهاجم به دیتابیس قابل دور زدن است (او می‌تواند همه را بازمحاسبه کند)؛ برای همین `last_hash` هر شب همراه خروجی بیرونی (بخش O) خارج از هاست ذخیره می‌شود.

### ۵.۵ ممنوع‌ها در `meta`
کلیدهای `password, otp, code, token, secret, authorization, card, national_id` و هر مقدار شبیه شماره موبایل کامل (regex) → `AuditLogger` آن‌ها را **رد** می‌کند (استثنا در test، حذف + هشدار در production). متن آگهی/پیام کامل ننویسید؛ فقط شناسه و نام فیلدها.

### ۵.۶ نگهداری
Job ماهانه `audit:prune`: ردیف‌های قدیمی‌تر از `retention.audit_months` را در دسته‌های ۱۰۰۰تایی حذف می‌کند (از قدیمی‌ترین)، قبلش checkpoint می‌سازد. ردیف‌هایی که subject آن‌ها در `legal_holds` (بخش L) است حذف **نمی‌شوند**. این تنها مسیر مجاز حذف لاگ است و فقط از همین دستور.

### ۵.۷ مدل
`AuditLog` Eloquent با `updating`/`deleting` که `LogicException` می‌دهد؛ `$timestamps=false`؛ فقط `AuditLogger` و `AuditPruner` اجازه ساخت/حذف دارند (تست معماری).

---

## ۶. شرایط استفاده و حریم خصوصی (`terms_documents`)

### ۶.۱ جدول
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| type | string(16) | `terms` / `privacy` |
| version | string(16) | مثل `1.0`، یکتا در هر type |
| title | string(200) | |
| body | longText | Markdown محدود (بدون HTML خام) |
| body_sha256 | char(64) | هنگام انتشار محاسبه می‌شود |
| status | string(16) | `draft` / `published` / `retired` |
| requires_reacceptance | boolean | تغییر بنیادی=true، اصلاح نگارشی=false |
| published_at | datetime null | |
| effective_at | datetime null | ≥ زمان انتشار |
| created_by_admin_id | | |
| created_at | | |

### ۶.۲ قواعد
1. `draft` قابل ویرایش؛ پس از `published` هیچ فیلدی (body، version، title) تغییر نمی‌کند (تست).
2. انتشار: فقط نقش مالک؛ `body_sha256` محاسبه؛ `effective_at` ≥ الان (برای تغییر بنیادی پیشنهاد ≥ ۷ روز بعد برای اطلاع‌رسانی **[فرض]**)؛ لاگ `terms.published`؛ نسخه قبلی هم‌نوع پس از `effective_at` جدید `retired` می‌شود.
3. «نسخه جاری» هر نوع = آخرین `published` که `effective_at ≤ now`.
4. نمایش به کاربر: نمایش متن، شماره نسخه و تاریخ اجرا.
5. نسخه‌های قدیمی هرگز حذف نمی‌شوند (مدرک حقوقی).
6. seed اولیه: نسخه `0.1` با متن راهنما «پیش‌نویس، پیش از لانچ جایگزین شود». **ممنوع:** لانچ عمومی با این متن (چک‌لیست O).

### ۶.۳ API
`TermsService::current(type)`, `TermsService::pendingFor(User): Collection` (اسنادی که کاربر باید بپذیرد)، `TermsService::publish(...)`. ثبت پذیرش در بخش B است (`terms_acceptances`)، ولی منطق «چه چیزی لازم است» اینجاست:
- کاربر نیاز به پذیرش دارد اگر برای `terms` جاری هیچ پذیرشی ندارد، یا نسخه جاری `requires_reacceptance=true` است و کاربر نسخه جدیدتر یا مساوی آن را نپذیرفته.
- `privacy`: اعلام و پذیرش در ثبت‌نام؛ همان قاعده.

---

## ۷. سرویس‌های مشترک (فهرست قرارداد)

| کلاس | امضا/مسئولیت |
|---|---|
| `Settings` | `get(key)`, `set(key, value, adminId, reason)`, `all()` |
| `AuditLogger` | بند ۵.۲ |
| `RequestContext` | `ip()`, `userAgent()`, `requestId()` |
| `Normalizer` | بند ۳ |
| `TehranClock` | `now()`, `startOfDay()`, `endOfDay()`, `toJalali(Carbon)` |
| `TermsService` | بند ۶.۳ |
| `Phone` | `normalize()`, `mask()`, `hash()` (HMAC با `PHONE_PEPPER` برای لاگ‌ها) |

---

## ۸. زمینه درخواست (`RequestContext`) و IP

- IP واقعی فقط از `request()->ip()` با پیکربندی `TrustProxies`: اگر پشت CDN/پروکسی نیستیم **هیچ هدر forwarded را باور نکن**. اگر روزی پشت پروکسی بود، فقط IPهای آن را trust کن.
- `request_id`: ULID تولید‌شده در middleware اول، هم در هدر پاسخ `X-Request-Id` و هم در لاگ برنامه.
- UA به ۲۵۵ نویسه بریده می‌شود.

## ۹. هدرها و Middleware عمومی

| Middleware | کار |
|---|---|
| `RequestContextMiddleware` | `request_id` |
| `SecurityHeaders` | `X-Content-Type-Options: nosniff`، `X-Frame-Options: DENY` (به‌جز صفحاتی که لازم باشد)، `Referrer-Policy: strict-origin-when-cross-origin`، `Permissions-Policy` بسته، `Strict-Transport-Security` (فقط production با HTTPS)، `Content-Security-Policy` پایه (تدریجی، ابتدا Report-Only) |
| `NoIndexForPrivate` | `X-Robots-Tag: noindex, nofollow` برای مسیرهای پنل/ورود/OTP/ادمین |
| `ForceHttps` | ریدایرکت در production |

---

## ۱۰. Jobها و زمان‌بندی (بخش A)

| دستور | زمان | کار | ایدمپوتنت |
|---|---|---|---|
| `audit:verify` | روزانه ۰۳:۳۰ تهران | بازمحاسبه زنجیره | بله |
| `audit:replay` | هر ۱۰ دقیقه | وارد کردن `audit_fallback` | بله (با شناسه یکتای رویداد) |
| `audit:prune` | ماهانه | بند ۵.۶ | بله |
| `model:prune` | روزانه (برای مدل‌های دارای `Prunable` بخش‌های دیگر) | | بله |

Cron هاست: یک خط `* * * * * php artisan schedule:run`. هر دستور سقف زمان اجرا (مثلاً ۴۵ ثانیه) دارد و در اجرای بعدی ادامه می‌دهد (به‌دلیل محدودیت هاست اشتراکی).

---

## ۱۱. معیار پذیرش (تست‌ها)

فرمت: **Given / When / Then**

**تنظیمات**
- A-T01: Given کلید ثبت‌نشده، When `Settings::set`، Then استثنا.
- A-T02: Given `otp.expire_seconds` با مقدار 10، When set، Then رد (زیر حداقل).
- A-T03: Given set بدون `reason` (یا کوتاه‌تر از ۱۰ نویسه)، Then رد.
- A-T04: Given set موفق، Then یک ردیف `settings_history` با old/new و یک `audit_logs` `settings.changed` ساخته شود و کش پاک شود.
- A-T05: Given override وجود ندارد، When `get`، Then پیش‌فرض رجیستری با نوع درست (int نه string).
- A-T06: Given `payments.enabled` با ادمین غیرمالک، Then رد.

**لاگ**
- A-T07: `update()` و `delete()` روی `AuditLog` استثنا می‌دهد.
- A-T08: `record` با `meta['otp']` یا مقدار شبیه شماره کامل → رد در test.
- A-T09: دو `record` پشت‌سرهم → `prev_hash` ردیف دوم = `row_hash` اول.
- A-T10: دستکاری یک ستون در دیتابیس → `audit:verify` ناهماهنگی را گزارش می‌دهد و شناسه ردیف را می‌گوید.
- A-T11: رویداد بحرانی با شکست نوشتن → تراکنش عملیات rollback شود؛ رویداد غیربحرانی → عملیات ادامه، رکورد در `audit_fallback`.
- A-T12: `audit:prune` ردیف‌های subject دارای legal hold را حذف نکند و checkpoint بسازد؛ `audit:verify` بعد از prune هم موفق باشد.
- A-T13: رویداد خارج از کاتالوگ → استثنا در test.

**شرایط**
- A-T14: ویرایش `body` سندِ `published` ممنوع.
- A-T15: `TermsService::current('terms')` سند `published` با `effective_at` آینده را برنگرداند.
- A-T16: انتشار نسخه جدید، `body_sha256` درست را ذخیره کند (تغییر یک کاراکتر → هش متفاوت).
- A-T17: `pendingFor(user)`: کاربر با نسخه ۱.۰ پذیرفته، نسخه ۱.۱ با `requires_reacceptance=false` → لیست خالی؛ نسخه ۲.۰ با `true` → شامل.

**نرمال‌سازی**
- A-T18: همه ردیف‌های جدول بند ۳.۱ (ورودی/خروجی دقیقاً همان).
- A-T19: `Normalizer::number('۱٬۲۵۰٬۰۰۰ ')` → 1250000؛ `'12a'` → null.
- A-T20: `letters('كيان')` → `کیان`.

**معماری**
- A-T21: هیچ `forceDelete(` در کد برنامه به‌جز پوشه Purger بخش L (تست با اسکن کد).
- A-T22: هیچ `{!!` در Blade به‌جز فهرست مجاز.
- A-T23: ماژول‌ها به مدل‌های Eloquent یکدیگر وابسته نیستند (قاعده مرز).
- A-T24: `SecurityHeaders` در پاسخ‌های عمومی و `NoIndexForPrivate` در مسیر `/login` اعمال شود.

---

## ۱۲. خارج از دامنه (ساخته نشود)
رابط پنل تنظیمات، ارسال بیرونی لاگ (O)، هر جدول/منطق کاربر یا آگهی، ذخیره تنظیمات داخل کد به‌جای رجیستری، لاگ‌گیری از متن کامل آگهی/پیام.

## ۱۳. ابهام‌های باز
1. **[حقوقی]** مدت نگهداری `audit_logs` و IP (پیش‌فرض ۲۴ ماه هم‌راستا با نگهداری آگهی؛ لاگ نباید زودتر از آگهی پاک شود) و اعلام آن در سیاست حریم خصوصی.
2. زنجیره هش: آیا برای شروع کافی است یا همان ساده (بدون هش) تا بعداً؟ (پیشنهاد من: همین حالا، چون بعداً اضافه‌کردنش به داده قدیمی ممکن نیست.)
3. CSP: ابتدا Report-Only و بعد اجباری؟ (پیشنهاد: بله.)
4. `requires_reacceptance` و فاصله ≥ ۷ روز برای تغییر بنیادی: تأیید؟
5. مقادیر اولیه `limits.*` (در F نهایی می‌شود).
6. کانال اعلان به مالک هنگام شکست `audit:verify`: ایمیل داخلی یا پیامک؟
