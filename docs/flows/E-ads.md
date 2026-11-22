# بخش E: آگهی: مشخصات تفصیلی

> نسخه سند: 2.1 | وابستگی: A، B، D (کاتالوگ)، و **رابط** F (نه پیاده‌سازی F)
> **[فرض]** = تصمیم من، نیازمند تأیید | **[حقوقی]** = با وکیل نهایی شود
> ایجنت: آنچه «ممنوع/خارج از دامنه» است را نساز. هر ابهام را قبل از کد بپرس. هر فیلد، قید و پیام در این سند تعریف شده؛ چیزی از خودت اختراع نکن.

---

## ۰. تغییرات نسخه ۲.۱ (تصمیم‌های جدید مالک)

| # | تصمیم | اثر در سند |
|---|---|---|
| ۱ | **حذف نهایی آگهی از دیتابیس: ۲۴ ماه** (کلید `retention.ads_server_months`) | §۱۱.۳، §۹.۴، تست E-T42/E-T61 |
| ۲ | **آگهی غیرفعال فقط در فهرست دیده می‌شود**؛ مالک نمی‌تواند وارد صفحه آن شود یا ویرایشش کند | §۱۱.۴، §۱۳، تست E-T51 تا E-T54 |
| ۳ | **هر آگهی جدید و هر ویرایش، منتظر تأیید سیستم می‌ماند** (بدون انتشار فوری) | §۵، §۶.۲، §۸.۱، تست E-T15 تا E-T17، E-T23، E-T24 |
| ۴ | حالت‌های `post_review/pre_review` و صف «بازبینی پس از انتشار» **حذف شد** (ویرایش همیشه پیش از انتشار بررسی می‌شود) | §۸.۱ |

## ۱. هدف و مرز

**هست:** داده آگهی، ماشین حالت، فرم ثبت/ویرایش، تصاویر، انقضا/تمدید/نردبان، فروخته‌شدن، حذف، نسخه‌های ویرایش، تاریخچه وضعیت، قراردادهای بیرونی (رویداد و Query).
**نیست:** منطق ممیزی/سقف/تکراری (F)، صفحه عمومی و سئو (G)، امتیاز (H)، پنل «آگهی‌های من» (J؛ E فقط Query می‌دهد)، پرداخت (M)، رابط ادمین (C/K).

## ۲. زیربخش‌ها
| کد | زیربخش | خروجی قابل‌تست |
|---|---|---|
| E1 | مدل داده و ماشین حالت | انتقال مجاز/غیرمجاز |
| E2 | فرم و ارسال (Submit) | چرخه کامل ثبت |
| E3 | تصاویر | خط لوله امن تصویر |
| E4 | ویرایش و نسخه‌ها | قفل فیلدها، revision |
| E5 | انقضا، تمدید، نردبان | Jobها و سقف‌ها |
| E6 | فروخته‌شد، حذف، تاریخچه، پاک‌سازی | Query تاریخچه، Purger |
| E7 | رویدادها، لاگ، خروجی عمومی | allow-list، رویدادها |

## ۳. ورودی/خروجی بین بخش‌ها

**قرارداد از D (باید در سند D تعریف شود):**
| جدول/منبع | فیلدهای لازم |
|---|---|
| `brands` | id, name_fa, name_en, slug, is_active |
| `car_models` | id, brand_id, name_fa, slug, is_active, year_from/year_to (+calendar) اختیاری |
| `trims` (تیپ) | id, model_id, name_fa, is_active (اختیاری **[فرض]**) |
| `cities` | id, province_id, name_fa, slug, is_active |
| `colors` | id, name_fa, is_active |

**رابط‌هایی که E تعریف می‌کند و F پیاده‌سازی می‌کند** (E هرگز به کلاس‌های F وابسته نیست؛ جلوگیری از وابستگی دوری):
```php
interface ModerationGate {
    // خطای محتوا (سخت): آگهی draft می‌ماند
    public function contentViolations(AdDraftData $d): array;   // [ViolationCode => پیام]
    // سقف‌ها (سخت): draft می‌ماند
    public function checkLimits(User $u, ?Ad $ad, string $action): LimitResult; // ok | exceeded(reason, retryAt)
    // تصمیم نهایی: تکراری، قیمت غیرعادی، ...
    public function evaluate(Ad $ad): ModerationDecision;       // approve | review | reject + rule_code + public_reason + internal_note
    // برای شمارش سقف‌ها: E داده می‌دهد
}
interface AdCounter { // E پیاده‌سازی می‌کند، F استفاده می‌کند
    public function submittedSince(User $u, CarbonInterface $since): int;
    public function activeCount(User $u): int;
    public function lastSubmittedAt(User $u): ?CarbonInterface;
}
```
تا زمانی که F ساخته نشده: `NullModerationGate` (هیچ تخلف/سقفی؛ همه `approve`) در `local`/`testing` bind می‌شود. **در production، نبودن F = راه‌اندازی عمومی ممنوع** (چک‌لیست O).

**خروجی‌ها:**
`AdCounter`، `AdHistoryQuery`، `AdPublicResource`، `AdAdminService`، `AdPurger`، `AdCloner` (اختیاری) و رویدادهای بند ۱۲.

---

## ۴. مدل داده

### ۴.۱ `ads`
| ستون | نوع | قید | توضیح |
|---|---|---|---|
| id | bigint unsigned | PK | |
| user_id | bigint unsigned | FK users, index | |
| title | string(160) | null تا اولین ارسال | **تولیدشده** از کاتالوگ؛ کاربر ویرایش نمی‌کند |
| slug | string(190) | null تا اولین ارسال | حروف لاتین کوچک و خط تیره؛ ساخت در بند ۶.۴ |
| brand_id | bigint unsigned | FK(D) | قفل پس از اولین ارسال |
| model_id | bigint unsigned | FK(D) | قفل |
| trim_id | bigint unsigned | null, FK(D) | قفل |
| year | smallint unsigned | | قفل |
| year_calendar | string(10) | `jalali`/`gregorian` | قفل. (خودروهای ساخت داخل معمولاً شمسی، وارداتی میلادی) |
| condition | string(8) | `used`/`zero` | قفل |
| city_id | bigint unsigned | FK(D) | |
| mileage | int unsigned | null | کیلومتر؛ برای `zero` همیشه 0 |
| color_id | bigint unsigned | null, FK(D) | |
| fuel_type | string(16) | | `petrol|dual_cng|dual_lpg|diesel|hybrid|electric` |
| gearbox | string(16) | | `manual|automatic` |
| body_condition | string(24) | null | `unpainted|minor_paint|partial_paint|full_paint|accident`؛ برای `used` الزامی |
| sale_type | string(12) | | `cash|installment` |
| price_type | string(12) | | `fixed|negotiable|call` |
| price | bigint unsigned | null | تومان |
| down_payment | bigint unsigned | null | فقط installment؛ **یک مقدار** |
| installment_count | tinyint unsigned | null | ماه |
| installment_amount | bigint unsigned | null | تومان در ماه |
| description | text | | بعد از نرمال‌سازی |
| contact_phone | char(11) | | **snapshot** شماره حساب هنگام ایجاد |
| status | string(20) | index | بند ۵ |
| reject_reason_public | string(500) | null | به کاربر نمایش داده می‌شود |
| reject_reason_internal | string(1000) | null | فقط ادمین |
| rejected_by | string(8) | null | `admin`/`system` |
| admin_note | string(1000) | null | فقط ادمین |
| review_mode | string(8) | null | فقط وقتی `pending_review`: `auto` (ارزیابی سیستمی) یا `manual` (صف ادمین) |
| pending_since | datetime | null, index | زمان ورود به `pending_review` (سن در صف / SLA) |
| created_by_admin_id | bigint unsigned | null | آگهی ساخته‌شده توسط ادمین (C) |
| first_submitted_at | datetime | null | **زمان قفل شدن فیلدها** |
| submitted_at | datetime | null | آخرین ارسال |
| first_published_at | datetime | null | |
| last_activated_at | datetime | null | آخرین بار که `active` شد |
| expires_at | datetime | null, index | |
| bumped_at | datetime | null | |
| ended_at | datetime | null | پایان کسب‌وکاری (expired: برابر `expires_at`؛ sold: زمان فروش؛ deleted: زمان حذف) |
| retention_anchor_at | datetime | null, index | بند ۹.۱ |
| renewed_count | smallint unsigned | default 0 | |
| row_version | int unsigned | default 1 | قفل خوش‌بینانه ویرایش |
| created_at, updated_at, deleted_at | | | |

**ایندکس‌ها:** `(status, expires_at)`، `(user_id, status)`، `(brand_id, model_id, year, status)`، `(city_id, status)`، `(status, last_activated_at)`، `(retention_anchor_at)`، `(user_id, submitted_at)` (شمارش سقف‌ها)، `(status, review_mode, pending_since)` (صف بررسی و Job).
**CHECK در سطح برنامه:** `condition=zero ⇒ mileage=0`؛ `price_type=call ⇒ price null`؛ `sale_type=installment ⇒ down_payment not null`.

### ۴.۲ `ad_images`
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| ad_id | FK, index | |
| disk | string(16) | `public_media` |
| path_original | string(255) | مسیر نسبی WebP اصلی (پس از تغییر اندازه) |
| path_medium | string(255) | عرض 800 |
| path_thumb | string(255) | عرض 400 |
| position | tinyint unsigned | ۱ = تصویر اصلی |
| width, height | smallint | ابعاد خروجی |
| size_bytes | int | |
| sha256 | char(64), index | هش فایل خروجی (برای F) |
| created_at, deleted_at | | |

### ۴.۳ `ad_status_history` (فقط‌افزودنی؛ **بدون FK/cascade**، تا پس از purge باقی بماند)
id, ad_id (index), from_status (null برای ایجاد), to_status, actor_type (`user|admin|system`), actor_id null, rule_code string(48) null, reason_public string(500) null, reason_internal string(1000) null, created_at datetime(6).

### ۴.۴ `ad_revisions`
id, ad_id (index), kind (`edit|admin_edit|resubmit`), snapshot json (فیلدهای **قبل** از تغییر + فهرست شناسه تصاویر)، changed_fields json, changed_by_type, changed_by_id, created_at.
(با purge حذف می‌شود؛ حاوی متن آگهی است.)

### ۴.۵ `ad_bumps`
id, ad_id (index), user_id (index), bumped_at (index). برای شمارش سقف روزانه.

---

## ۵. وضعیت‌ها

| وضعیت | معنی | عمومی؟ | تجربه مالک در پنل |
|---|---|---|---|
| `draft` | پیش‌نویس | خیر | صفحه ویرایش |
| `pending_review` | **منتظر تأیید سیستم/ادمین** | خیر | فقط پیش‌نمایش؛ **بدون ویرایش**؛ فقط حذف |
| `active` | منتشرشده | **بله** | صفحه آگهی + آمار + ویرایش (هر ویرایش → `pending_review`) |
| `rejected` | رد شده (قابل اصلاح و ارسال مجدد) | خیر | صفحه ویرایش (برای اصلاح) |
| `expired` | مهلت تمام شده | خیر | **فقط ردیف فهرست** (+ دکمه تمدید) |
| `sold` | فروخته شده | خیر | **فقط ردیف فهرست** |
| `deleted` | حذف توسط کاربر | خیر | **فقط ردیف فهرست** (آرشیو) |
| `suspended` | تعلیق توسط ادمین | خیر | **فقط ردیف فهرست** + دلیل عمومی |

**قاعده «آگهی غیرفعال»:** `expired`، `sold`، `deleted`، `suspended` (جزئیات §۱۱.۴).

### ۵.۱ جدول انتقال‌ها (غیر از این‌ها = `IllegalTransition`)
| # | از → به | کننده | پیش‌شرط | اثرات جانبی (همه در یک تراکنش) |
|---|---|---|---|---|
| T1 | (جدید) → draft | کاربر | کاربر active | `ad.created` |
| T2 | draft/rejected → **pending_review** | کاربر (Submit) | بند ۶.۲ | `review_mode` از `ads.moderation_mode`؛ `pending_since=now`؛ `submitted_at=now` |
| T3 | pending_review → active | **سیستم** (`review_mode=auto`، evaluate=approve) یا **ادمین** `ads.review` | | `first_published_at ??= now`، `last_activated_at=now`، `review_mode=null`؛ **اگر `expires_at` خالی یا گذشته است** → `now + ads.active_days`، وگرنه **تغییر نمی‌کند** (ویرایش عمر آگهی را تمدید نمی‌کند)؛ `retention_anchor_at=null`؛ `reject_*=null` |
| T4 | pending_review → rejected | سیستم (evaluate=reject) یا ادمین (`reason_public` ≥ ۱۰ نویسه) | | `rejected_by`، دلیل‌ها، anchor=now |
| T5 | pending_review (auto) → pending_review (manual) | سیستم | evaluate=review یا زمان انتظار خودکار از `ads.auto_review_max_minutes` گذشت | فقط `review_mode=manual`؛ ردیف تاریخچه با `rule_code` |
| T6 | active → expired | Job | `expires_at ≤ now` | `ended_at=expires_at`، anchor |
| T7 | expired → **pending_review** | کاربر (تمدید) | بند ۸.۲ | `renewed_count++`، `ended_at=null`، anchor=null |
| T8 | active/expired → sold | کاربر | | `ended_at=now`، anchor |
| T9 | draft/pending_review/rejected/active/expired → deleted | کاربر | | `deleted_at=now`، `ended_at=now`، anchor |
| T10 | active/pending_review → suspended | ادمین `ads.suspend` | reason الزامی | anchor |
| T11 | suspended → active/rejected/deleted | ادمین | reason | anchor طبق مقصد |
| T12 | active → **pending_review** | کاربر (ویرایش، **هر فیلد مجاز**) | تغییر واقعی | بند ۸.۱؛ `expires_at` دست نمی‌خورد؛ رویداد `AdVisibilityChanged(temporary)` |
| T13 | draft → deleted | Job (TTL) | `updated_at < now − ads.draft_ttl_days` | |
| T14 | (جدید) → active | ادمین (C) با `ads.create_for_user` + `ads.review` | دلیل الزامی | `rule_code=ADMIN_CREATED`، `created_by_admin_id` |

**قواعد کلی:** هر انتقال با `lockForUpdate()` و بررسی دوباره `status`؛ یک ردیف `ad_status_history`؛ لاگ A (`ad.status_changed`، بحرانی برای مقصد `active/suspended/rejected`)؛ رویداد پس از commit.
هر کلاس انتقال فقط از طریق `AdStateMachine::transition(Ad $ad, Status $to, Actor $actor, TransitionContext $ctx)`؛ **ممنوع:** تغییر مستقیم `$ad->status = ...` در هر جای دیگر (تست معماری).
**هیچ مسیری از `draft` یا `rejected` مستقیم به `active` وجود ندارد.**

---

## ۶. فلوها

### ۶.۱ ایجاد پیش‌نویس (`POST /panel/ads`)
1. کاربر `active` و شرایط پذیرفته (middleware B).
2. مقادیر اولیه خالی؛ `contact_phone = user.phone`، `status=draft`.
3. اگر کاربر بیش از `X` پیش‌نویس باز دارد (**[فرض]** 10) → «ابتدا پیش‌نویس‌های قبلی را تکمیل یا حذف کنید».
4. ریدایرکت به فرم ویرایش `/panel/ads/{id}/edit`.

### ۶.۲ ارسال آگهی (Submit) `POST /panel/ads/{ad}/submit`
**پیش‌شرط:** مالک (404 برای دیگران)، `status ∈ {draft, rejected}`.
**گام‌ها (ترتیب مهم؛ شکست در هر گام = توقف، آگهی `draft/rejected` می‌ماند):**
1. شروع تراکنش؛ قفل ردیف آگهی و ردیف کاربر (`lockForUpdate`) تا شمارش سقف‌ها با درخواست هم‌زمان قاطی نشود.
2. اگر `status` دیگر draft/rejected نیست (دوبار کلیک/دو تب) → ریدایرکت به همان آگهی با پیام «این آگهی قبلاً ارسال شده است». (idempotent)
3. کاربر `active` باشد.
4. **اعتبارسنجی کامل فیلدها** (بند ۷). خطا → بازگشت به فرم با خطای هر فیلد.
5. تعداد تصویر ≥ `ads.min_images`، ≤ `ads.max_images`.
6. `ModerationGate::contentViolations()` → هر تخلف خطای فیلد `description` (بند ۷.۲). آگهی draft می‌ماند.
7. `ModerationGate::checkLimits($user, $ad, 'submit')`: اگر `exceeded` → «سقف آگهی شما پر است: {reason}. {retryAt}». آگهی draft می‌ماند. (**این رد نیست؛ تقصیر آگهی نیست.**)
8. تولید `title` و `slug` اگر برای اولین بار است (قفل می‌شوند)، `first_submitted_at` (اگر null)، `submitted_at=now`. اگر `rejected` بوده: `ad_revisions(kind=resubmit)`.
9. **انتقال T2 → `pending_review`** (هرگز مستقیم active): `review_mode = auto` اگر `ads.moderation_mode=auto_then_manual` و `manual` اگر `manual_only`؛ `pending_since=now`.
10. `ad_status_history` + لاگ‌ها (`ad.submitted`، `ad.status_changed`).
11. commit؛ سپس رویدادها: `AdSubmitted`، `AdPendingReview`.
12. پیام به کاربر: «آگهی شما ثبت شد و در انتظار تأیید است. نتیجه در پنل نمایش داده می‌شود.» (در حالت دستی: «معمولاً ظرف {X} ساعت».)

### ۶.۲.۱ ارزیابی سیستمی (Job `ads:moderate-pending`)
اجرا: **هر دقیقه** (Cron)، سقف ۵۰ آگهی و ~۴۵ ثانیه در هر اجرا؛ ایدمپوتنت.
1. انتخاب `status=pending_review AND review_mode=auto` به ترتیب `pending_since` (قدیمی‌ترین اول).
2. برای هر آگهی، در تراکنش جدا با `lockForUpdate` و بررسی دوباره وضعیت/`review_mode` (اگر ادمین زودتر تصمیم گرفته بود، رد شو).
3. `ModerationGate::evaluate($ad)`:
   - **approve** → T3 (actor=system).
   - **review** → T5 (`review_mode=manual`، با `rule_code`)؛ آگهی به صف ادمین می‌رود.
   - **reject** → T4 (actor=system) با دلیل عمومی/داخلی.
4. خطای غیرمنتظره (استثنا): آگهی `pending_review` می‌ماند، لاگ برنامه، تلاش در اجرای بعد.
5. **شبکه ایمنی:** آگهی `auto` که بیش از `ads.auto_review_max_minutes` (پیش‌فرض ۱۵) منتظر مانده → T5 (manual) تا هیچ آگهی بی‌صاحب نماند.
6. تا ساخت F: `NullModerationGate` (فقط local/testing) همه را `approve` می‌کند، ولی **همچنان از مسیر pending و Job** (رفتار محصول در تست درست دیده شود).

### ۶.۳ ایجاد/ویرایش پیش‌نویس (`PUT /panel/ads/{ad}`)
بند ۸ (ویرایش) برای همه وضعیت‌ها. ذخیره پیش‌نویس **اعتبارسنجی نرم** دارد (فیلدهای ناقص مجاز؛ فقط نوع/قالب بررسی)، اعتبارسنجی کامل فقط در Submit.

### ۶.۴ ساخت `title` و `slug`
- `title = "{brand.name_fa} {model.name_fa} [{trim.name_fa}] {year}"` ؛ سال با تقویم خودش (شمسی/میلادی).
- `slug = "{brand.slug}-{model.slug}-{year}"` (در صورت وجود trim: `-{trim.slug}`)، فقط `[a-z0-9-]`، حداکثر ۱۹۰. شناسه در URL می‌آید (G): `/ads/{id}-{slug}`. اگر slug عوض شود G با 301 به نشانی درست می‌برد.
- هر دو **پس از اولین ارسال ثابت‌اند**.

---

## ۷. اعتبارسنجی فیلدها

همه ورودی‌ها قبل از اعتبارسنجی با `Normalizer` (A) نرمال می‌شوند.

### ۷.۱ جدول قواعد
| فیلد | قاعده | پیام خطا (نمونه) |
|---|---|---|
| brand_id | موجود و `is_active` | «برند را انتخاب کنید.» |
| model_id | موجود، متعلق به برند، فعال | «مدل با برند انتخاب‌شده سازگار نیست.» |
| trim_id | اختیاری؛ اگر هست متعلق به مدل | |
| year_calendar | `jalali|gregorian` | |
| year | jalali: ۱۳۴۰ تا (سال شمسی جاری + ۱)؛ gregorian: ۱۹۶۰ تا (سال میلادی جاری + ۱). اگر D بازه تولید مدل را دارد و سال خارج از آن است → **هشدار نرم** `year_outside_model_range` به F (→ review) | «سال ساخت معتبر نیست.» |
| condition | `used|zero` | |
| mileage | `used`: عدد صحیح `0..ads.mileage.max`؛ `zero`: نادیده و 0 | «کارکرد باید عددی بین ۰ تا {max} کیلومتر باشد.» |
| city_id | موجود، فعال | |
| color_id | اختیاری، موجود | |
| fuel_type, gearbox | الزامی، enum | |
| body_condition | `used`: الزامی؛ `zero`: null | «وضعیت بدنه را مشخص کنید.» |
| sale_type | `cash|installment` | |
| price_type | `fixed|negotiable|call` | |
| price | `fixed`: الزامی؛ `negotiable`: اختیاری؛ `call`: باید خالی. اگر مقدار دارد: `ads.price.min ≤ price ≤ ads.price.max` | «قیمت باید بین {min} و {max} تومان باشد.» |
| down_payment | `installment`: الزامی، >۰ و اگر `price` هست `< price`؛ `cash`: باید خالی | «پیش‌پرداخت معتبر نیست.» |
| installment_count / amount | `installment`: اختیاری، عدد مثبت، count ≤ 120 | |
| description | بعد از نرمال‌سازی: `min_chars ≤ طول ≤ max_chars`؛ بدون HTML (`strip_tags`)؛ حذف نویسه‌های کنترلی و ایموجی | «توضیحات باید بین {min} و {max} نویسه باشد.» |
| (cash و installment هم‌زمان) | **ممنوع** (فقط یک sale_type)؛ سناریوی «نقد/اقساط» با پیش‌پرداخت‌های متنوع مجاز نیست | |

### ۷.۲ تخلف‌های محتوا (`ModerationGate::contentViolations`)
کدها و پیام‌های عمومی (جزئیات الگوریتم در F؛ اینجا قرارداد):
| کد | شرط (خلاصه) | پیام |
|---|---|---|
| `PHONE_IN_TEXT` | شماره موبایل/ثابت در متن (با ارقام فارسی، فاصله، نقطه، خط تیره، حروف به‌جای رقم) | «درج شماره تماس در توضیحات مجاز نیست؛ شماره شما به‌صورت خودکار نمایش داده می‌شود.» |
| `URL_IN_TEXT` | لینک یا دامنه | «درج لینک مجاز نیست.» |
| `SOCIAL_HANDLE` | `@id`، تلگرام/اینستاگرام/واتساپ/کانال و معادل‌ها | «درج آیدی شبکه‌های اجتماعی مجاز نیست.» |
| `PROMO_TEXT` | تبلیغ نمایشگاه/نمایندگی/خدمات دیگر | «توضیحات باید فقط درباره همین خودرو باشد.» |
| `NOT_PERSIAN` | کمتر از `ads.description.min_persian_percent` درصد حروف فارسی (فینگلیش/انگلیسی) | «توضیحات را به فارسی بنویسید.» |
| `REPEATED_CHARS` | تکرار بیش از ۱۰ نویسه مشابه یا کلمه تکراری | «متن نامعتبر است.» |
| `PROFANITY` | فهرست کلمات ممنوع | «متن شامل عبارت نامناسب است.» |
این‌ها **سخت** هستند: آگهی draft می‌ماند و کاربر اصلاح می‌کند. اضافه شدن کد جدید بدون تغییر E.

---

## ۸. ویرایش، تمدید، نردبان

### ۸.۱ ویرایش (E4)
**قاعده اصلی:** بعد از اولین ارسال، **هر تغییر واقعی** در آگهی `active` آن را به `pending_review` برمی‌گرداند (T12) و تا تأیید سیستم/ادمین از عموم برداشته می‌شود. در `pending_review` ویرایش ممکن نیست.

| وضعیت | ویرایش مالک |
|---|---|
| `draft` | همه فیلدها آزاد (اعتبارسنجی نرم) |
| `rejected` | بله (فیلدهای قفل‌نشده) و سپس ارسال مجدد |
| `active` | بله → ذخیره = T12 (`pending_review`) |
| `pending_review` | **خیر** (فقط پیش‌نمایش و حذف) |
| `expired/sold/deleted/suspended` | **خیر** (فقط فهرست، §۱۱.۴) |

**گروه‌بندی فیلدها:**
| گروه | فیلدها | رفتار |
|---|---|---|
| قفل | brand_id, model_id, trim_id, year, year_calendar, condition, title, slug | پس از `first_submitted_at` غیرقابل‌ویرایش (ادمین فقط با `ads.edit_locked` و reason) |
| قابل ویرایش | price*, down_payment, installment_*, mileage, color_id, fuel_type, gearbox, body_condition, city_id, description, تصاویر | **همه** باعث بررسی مجدد می‌شوند |

**مراحل ویرایش آگهی `active`:**
1. مالک؛ مقایسه `row_version` فرم با دیتابیس (اگر فرق داشت: «آگهی در بین زمان تغییر کرده، دوباره بارگذاری کنید»).
2. اعتبارسنجی کامل + `contentViolations` برای فیلدهای تغییرکرده؛ خطا → هیچ چیز ذخیره نمی‌شود.
3. **اگر هیچ مقداری واقعاً تغییر نکرده**: بدون تغییر وضعیت و بدون revision (پیام «تغییری وجود ندارد»).
4. `ad_revisions(kind=edit)` با snapshot قبل از تغییر.
5. اعمال تغییر، `row_version++`.
6. T12: `status=pending_review`، `review_mode` طبق `ads.moderation_mode`، `pending_since=now`. **`expires_at` تغییر نمی‌کند.**
7. لاگ `ad.edited` (نام فیلدها) و `ad.status_changed`؛ رویدادها: `AdEdited`، `AdVisibilityChanged(becamePublic=false, temporary=true)`.
8. پیام: «تغییرات ثبت شد. آگهی تا تأیید دوباره از نتایج برداشته شده است.»
تصاویر: آپلود/حذف/ترتیب‌دهی روی آگهی `active` هم همین T12 را دارد (یک‌بار در هر جلسه ویرایش؛ بعد از آن آگهی `pending_review` است و ویرایش ممکن نیست).

**سئو:** صفحه آگهی در دوره بررسی برای G «موقتاً در دسترس نیست» است (۴۰۴ موقت، **نه ۴۱۰**؛ بند ۱۲). چون ارزیابی خودکار معمولاً ظرف چند دقیقه است، اثر سئویی کم است. **[پیشنهاد P1]** گزینه `keep_old`: نمایش نسخه تأییدشده قبلی تا تأیید نسخه جدید (نیازمند ذخیره تغییرات پیشنهادی جدا).

### ۸.۲ تمدید (`POST /panel/ads/{ad}/renew`)
پیش‌شرط‌ها (هر کدام شکست = پیام مشخص):
1. `status=expired` («فقط آگهی‌های منقضی قابل تمدیدند»).
2. `now ≤ ended_at + ads.renew.window_days` (وگرنه «مهلت تمدید گذشته؛ آگهی جدید ثبت کنید»).
3. اگر `ads.renew.max_times > 0`: `renewed_count < max_times`.
4. کاربر active؛ `ModerationGate::checkLimits($user, $ad, 'renew')`.
اثر (T7): `status=pending_review` (مثل ارسال: `review_mode`، `pending_since`)، `renewed_count++`، `ended_at=null`، anchor=null. پس از تأیید (T3) چون `expires_at` گذشته است، `expires_at = now + ads.active_days`.
**محل دکمه:** ردیف فهرست آگهی‌های من (آگهی منقضی صفحه جزئیات ندارد، §۱۱.۴).

### ۸.۳ نردبان (`POST /panel/ads/{ad}/bump`)
1. `status=active`.
2. سقف: تعداد `ad_bumps` این آگهی در **روز تقویمی تهران** < `ads.bump.per_ad_per_day`؛ و تعداد کل کاربر < `ads.bump.per_user_per_day`. شکست: «امروز بیش از این نمی‌توانید نردبان کنید؛ فردا دوباره تلاش کنید.»
3. درج `ad_bumps`، `bumped_at=now`، لاگ `ad.bumped`، رویداد `AdBumped`.
4. نردبان `expires_at` را تمدید نمی‌کند. تا پولی‌شدن: فقط سهمیه رایگان.

### ۸.۴ فروخته‌شد / حذف (E6)
- **فروخته‌شد (T8):** `sold`, `ended_at=now`, anchor=now، رویداد visibility.
- **حذف (T9):** با تأیید کاربر («حذف آگهی قابل بازگشت نیست»)، `deleted_at=now`.
- هر دو: G آگهی را فوراً از عموم برمی‌دارد (۴۱۰).

---

## ۹. تصاویر (E3)

### ۹.۱ خط لوله آپلود (`POST /panel/ads/{ad}/images`)
مالک؛ `status ∈ {draft, rejected, active, pending_review, expired}`؛ تعداد فعلی < `ads.max_images` (شمارش و تخصیص `position` **داخل تراکنش با قفل** ردیف آگهی).
گام‌ها برای هر فایل:
1. خطای آپلود PHP (`UPLOAD_ERR_*`) → پیام: «حجم فایل بیش از {max} مگابایت است.»
2. `size ≤ ads.image.max_mb`.
3. تشخیص نوع **واقعی** با `finfo` (نه پسوند/نه `Content-Type` ارسالی): فقط `image/jpeg`, `image/png`, `image/webp`.
4. `getimagesize`: ابعاد معتبر؛ `width ≥ min_width`, `height ≥ min_height`؛ `width×height ≤ ads.image.max_pixels` (قبل از decode؛ جلوگیری از اتمام حافظه).
5. **decode و re-encode کامل** با GD/Imagick (حذف هر payload پنهان، polyglot، متادیتا): اعمال چرخش EXIF **قبل** از حذف آن؛ حذف EXIF/GPS/ICC.
6. اگر عرض > `ads.image.max_output_width` → تغییر اندازه با حفظ نسبت.
7. خروجی WebP (کیفیت `ads.image.webp_quality`)؛ اگر WebP در GD نبود → JPEG (چک محیط، بند ۹.۳).
8. تولید `medium` (عرض ۸۰۰) و `thumb` (۴۰۰).
9. نام تصادفی: `ads/{yy}/{mm}/{40hex}.webp` (و `_m`, `_t`). ذخیره در دیسک `public_media`.
10. `sha256` فایل نهایی؛ درج ردیف `ad_images` با `position = max+1`.
11. لاگ `ad.image_added` (فقط `image_id`).
خطای هر فایل مستقل است؛ سایر فایل‌های همان درخواست ادامه می‌یابند و خلاصه خطاها نمایش داده می‌شود.

### ۹.۲ حذف/ترتیب
- حذف: `deleted_at` ردیف تصویر؛ `position`ها بازشماری؛ اگر آگهی `active` است و تعداد < `min_images` → رد («حداقل {n} تصویر لازم است»).
- ترتیب: `PATCH /panel/ads/{ad}/images/order` با آرایه شناسه‌ها (باید دقیقاً همان مجموعه تصاویر آگهی باشد).
- فایل فیزیکی تا purge/سیاست تصاویر (بند ۹.۴) می‌ماند.

### ۹.۳ دیسک و سرو
- دیسک `public_media` → `public/media/` (قابل سرو مستقیم برای سرعت و سئو).
- `public/media/.htaccess`:
  ```apache
  Options -Indexes
  php_flag engine off
  RemoveHandler .php .phtml .phar
  <FilesMatch "\.(php|phtml|phar|html?|js|svg)$">
      Require all denied
  </FilesMatch>
  <IfModule mod_headers.c>
      Header set Cache-Control "public, max-age=31536000, immutable"
      Header set X-Content-Type-Options "nosniff"
  </IfModule>
  ```
- نام‌ها تصادفی و غیرقابل‌حدس؛ محتوا تغییرناپذیر (immutable).
- دستور `ads:check-env` (قبل از استقرار): GD/Imagick و پشتیبانی WebP، `memory_limit`، `upload_max_filesize`/`post_max_size` ≥ تنظیمات، قابل‌نوشتن‌بودن مسیر، فعال‌نبودن اجرای PHP در `media` (تست با یک فایل آزمایشی).

### ۹.۴ نگهداری تصاویر
- پس از `AdPurger` (`retention.ads_server_months` = **۲۴ ماه**) همه فایل‌ها پاک می‌شوند.
- **کاربر شخصی [حقوقی/فرض]:** فایل‌های تصویر آگهی‌های غیرفعال (sold/deleted/expired) پس از `retention.personal_image_days` (کلید جدید؛ پیش‌فرض ۳۰) از انتهای آگهی **فیزیکی** حذف می‌شوند (ردیف می‌ماند با `deleted_at`)؛ دستور `ads:purge-images`.
- دستور هفتگی `ads:sweep-orphans`: فایل‌های روی دیسک که در `ad_images` نیستند (قدیمی‌تر از ۲۴ ساعت) حذف.

---

## ۱۰. زمان‌بندی (Jobها)

| دستور | زمان | کار | سقف دسته | ایدمپوتنت |
|---|---|---|---|---|
| `ads:expire` | هر ۱۰ دقیقه | `active` با `expires_at ≤ now` → expired (T6)، `ended_at = expires_at` | ۵۰۰ | هر ردیف در تراکنش جدا با بررسی دوباره وضعیت |
| `ads:cleanup-drafts` | روزانه ۰۴:۰۰ | T13 | ۵۰۰ | بله |
| `ads:purge-images` | روزانه ۰۴:۳۰ | بند ۹.۴ | ۲۰۰ | بله |
| `ads:sweep-orphans` | هفتگی | بند ۹.۴ | ۱۰۰۰ فایل | بله |
| `ads:pending-sla-report` | هر ساعت | شمارش `pending_review` با `review_mode=manual` قدیمی‌تر از ۴۸ ساعت برای داشبورد C | — | بله |
(حذف نهایی ۲۴ ماهه با `AdPurger` از بخش L اجرا می‌شود.)
همه دستورها سقف زمان اجرا (~۴۵ ثانیه) دارند و در اجرای بعد ادامه می‌دهند.

---

## ۱۱. تاریخچه کاربر، نگهداری، پاک‌سازی

### ۱۱.۱ `retention_anchor_at`
زمان ورود آگهی به وضعیت «غیرجاری»: `expired` (=`expires_at`)، `sold`، `deleted`، `rejected`، `suspended` (زمان انتقال). هنگام برگشت به `active/pending_review` برابر `null`. پیش‌نویس‌ها anchor ندارند (TTL جدا).

### ۱۱.۲ `AdHistoryQuery::forUser(User $u)` (برای J)
```
cutoff = TehranClock::now() - retention.user_view_months ماه
WHERE user_id = :u
  AND ( status IN ('active','pending_review','draft','rejected')   -- جاری: همیشه دیده می‌شود (draft تا TTL)
        OR retention_anchor_at >= :cutoff )                        -- غیرفعال‌ها فقط تا ۶ ماه
```
- باید `withTrashed()` باشد (آگهی `deleted` دارای `deleted_at` است).
- آگهی‌های غیرفعال قدیمی‌تر از ۶ ماه در پنل کاربر **دیده نمی‌شوند** ولی در دیتابیس می‌مانند (تا ۲۴ ماه). ادمین (با مجوز و لاگ) می‌بیند.
- تب‌ها: فعال، در انتظار تأیید، نیازمند اصلاح (rejected/draft)، **بایگانی** (expired + sold + deleted + suspended).

### ۱۱.۳ `AdPurger::purge(Ad $ad)` (فراخوانی فقط از L)
شرط‌ها: `status NOT IN (active, pending_review)` و `retention_anchor_at ≤ now − retention.ads_server_months` (**۲۴ ماه**) و آگهی در `legal_holds` نباشد.
در یک تراکنش (به ترتیب): ۱) حذف فایل‌های همه تصاویر (original/medium/thumb)؛ خطای حذف فایل → لاگ برنامه و ادامه، `sweep-orphans` بعداً جمع می‌کند ۲) `forceDelete` ردیف‌های `ad_images` ۳) حذف `ad_revisions` ۴) حذف `ad_bumps` ۵) **حذف آمار آگهی از N** (از طریق Contract) ۶) `forceDelete` آگهی ۷) لاگ بحرانی `ad.purged` (فقط شناسه).
**باقی می‌ماند:** `ad_status_history` و `audit_logs` (شناسه‌ها و دلیل‌ها؛ بدون متن آگهی) تا مدت نگهداری لاگ.
**ارتباط با کاربر:** حذف نهایی یک کاربر حذف‌شده (B/L) فقط وقتی انجام می‌شود که **هیچ آگهی‌ای** از او باقی نمانده باشد (آگهی‌ها اول پاک می‌شوند). پس شماره کاربر حذف‌شده عملاً تا پایان ۲۴ ماهه آخرین آگهی‌اش رزرو می‌ماند.

### ۱۱.۴ نمایش آگهی‌ها در پنل مالک: «فهرستی» در برابر «وارد‌شدنی»
| دسته | وضعیت‌ها | در پنل مالک |
|---|---|---|
| **وارد‌شدنی** | `draft`, `rejected`, `active` | صفحه جزئیات/ویرایش (و برای active: آمار با نمودار) |
| **پیش‌نمایش** | `pending_review` | صفحه فقط‌خواندنی (بدون فرم و بدون ویرایش)؛ فقط «حذف آگهی» |
| **فقط فهرست** | `expired`, `sold`, `deleted`, `suspended` | **ردیف خلاصه، بدون صفحه جزئیات و بدون ویرایش** |

**محتوای ردیف «فقط فهرست»:** تصویر کوچک، عنوان، وضعیت (با برچسب رنگی)، تاریخ‌ها (انتشار/پایان)، برای `suspended` و `rejected`: **دلیل عمومی** و راه تماس با پشتیبانی، و **سه عدد آمار** (نمایش در نتایج، بازدید، مشاهده شماره؛ فقط عدد، بدون نمودار).
**اقدام‌های مجاز روی ردیف:**
- `expired` (داخل مهلت): «تمدید» (§۸.۲).
- هر یک از چهار وضعیت: «ثبت آگهی مشابه» (`POST /panel/ads/{ad}/duplicate`، P1، `AdCloner::toDraft`).
- هیچ ویرایش، آپلود تصویر، نردبان یا «فروخته شد».
**مسیرها:** `GET /panel/ads/{ad}` و `/edit` برای این چهار وضعیت → ریدایرکت به فهرست با پیام «این آگهی غیرفعال است و فقط در فهرست قابل مشاهده است»؛ مسیرهای نوشتنی (`PUT`, تصاویر، `bump`, `mark-sold`) → ۴۰۳.
**`AdCloner::toDraft(Ad)`:** پیش‌نویس جدید با کپی فیلدهای قابل کپی (فیلدهای قفل **قابل‌تغییرند** چون آگهی جدید است)، بدون `slug/title/تاریخ‌ها/وضعیت`؛ تصاویر فقط اگر فایل‌هایشان هنوز روی دیسک هست (کپی فایل جدید با نام تصادفی)؛ آگهی اصلی دست‌نخورده؛ از سقف‌های F مثل ثبت عادی عبور نمی‌کند.

## ۱۲. رویدادها (همه **بعد از commit**)

| رویداد | محتوا | شنونده‌ها |
|---|---|---|
| `AdSubmitted` | ad_id, outcome | N (آمار)، F (صف) |
| `AdStatusChanged` | ad_id, from, to, actor, rule | اعلان‌ها (بعداً) |
| `AdVisibilityChanged` | ad_id, becamePublic(bool), temporary(bool) | **G**: پاک‌کردن کش، sitemap؛ `temporary=true` (در انتظار تأیید) → ۴۰۴ موقت، **نه ۴۱۰**؛ `temporary=false` (منقضی/فروخته/حذف/تعلیق) → ۴۱۰ |
| `AdEdited` | ad_id, fields | G (کش) |
| `AdPendingReview` | ad_id, review_mode, reason (`submit/edit/renew`) | C (صف/شمارنده خانه) |
| `AdBumped` | ad_id | G (کش فهرست) |
شنونده‌های سنگین (کش، sitemap) از صف `database`؛ سبک‌ها هم‌زمان.

---

## ۱۳. مسیرها و دسترسی

### ۱۳.۱ مسیرها
| متد | مسیر | هدف |
|---|---|---|
| GET | `/panel/ads/create` | شروع (می‌سازد draft و ریدایرکت) |
| POST | `/panel/ads` | ایجاد پیش‌نویس |
| GET | `/panel/ads/{ad}/edit` | فرم |
| PUT | `/panel/ads/{ad}` | ذخیره |
| POST | `/panel/ads/{ad}/images` | آپلود |
| DELETE | `/panel/ads/{ad}/images/{image}` | حذف تصویر |
| PATCH | `/panel/ads/{ad}/images/order` | ترتیب |
| POST | `/panel/ads/{ad}/submit` | ارسال |
| POST | `/panel/ads/{ad}/renew` | تمدید |
| POST | `/panel/ads/{ad}/bump` | نردبان |
| POST | `/panel/ads/{ad}/mark-sold` | فروخته‌شد |
| DELETE | `/panel/ads/{ad}` | حذف |
| POST | `/panel/ads/{ad}/duplicate` | ثبت آگهی مشابه از آگهی غیرفعال (P1) |
Middleware همه: `auth, terms.accepted, user.active, noindex, no-store`، با `throttle` (آپلود: ۳۰ در ساعت؛ submit: ۱۰ در ساعت).
**Route model binding محدود به مالک:** `{ad}` فقط از `$request->user()->ads()` (با `withTrashed` در موارد لازم) resolve می‌شود → آگهی دیگران **۴۰۴** (نه ۴۰۳) تا وجودش فاش نشود.

### ۱۳.۲ ماتریس دسترسی (Policy)
| عمل | مهمان | مالک | کاربر دیگر | ادمین (مجوز) |
|---|---|---|---|---|
| دیدن آگهی `active` (عمومی) | بله | بله | بله | بله |
| دیدن آگهی غیر `active` | خیر | بله | ۴۰۴ | `ads.view_private` + لاگ |
| ایجاد/ویرایش/ارسال | — | بله، فقط در `draft/rejected/active` (طبق §۸.۱) | ۴۰۴ | خیر (از C با `AdAdminService`) |
| دیدن صفحه جزئیات | — | `draft/rejected/active`؛ `pending_review` فقط‌خواندنی؛ غیرفعال‌ها **فقط ردیف فهرست** | ۴۰۴ | `ads.view_private` + لاگ |
| تمدید | — | فقط `expired` در مهلت (از ردیف فهرست) | ۴۰۴ | — |
| نردبان/فروخته | — | فقط `active` (فروخته: active/expired) | ۴۰۴ | — |
| حذف | — | همه به‌جز `deleted/sold` | ۴۰۴ | — |
| تأیید/رد (pending) | — | — | — | `ads.review` |
| تعلیق/رفع تعلیق | — | — | — | `ads.suspend` (+reason) |
| ویرایش فیلد قفل | — | خیر | — | `ads.edit_locked` (+reason، revision) |
| دیدن `contact_phone` کامل | عمومی: فقط با کلیک (G) | بله | با کلیک (G) | با لاگ |
`AdAdminService`: `approve`, `reject(publicReason, internalReason)`, `suspend`, `reinstate`, `edit` — همه reason، revision و لاگ دارند.

### ۱۳.۳ خروجی عمومی (allow-list)
`AdPublicResource` فقط این فیلدها را می‌دهد: `id, slug, title, brand, model, trim, year (+نمایش تقویم), condition, city, mileage, color, fuel_type, gearbox, body_condition, sale_type, price_type, price, down_payment, installment_count, installment_amount, description, images(medium/thumb), first_published_at, last_activated_at, seller {public_id, type, display_name, is_verified}`.
**هرگز:** `user_id`, `contact_phone`, `admin_note`, `reject_reason_*`, `row_version`, مسیر `original` تصویر (اگر لازم نیست). تست allow-list (بند ۱۴).

---

## ۱۴. معیار پذیرش (تست‌ها: Given / When / Then)

**ماشین حالت**
- E-T01: انتقال‌های جدول ۵.۱ همگی موفق؛ هر انتقال خارج جدول `IllegalTransition`.
- E-T02: هر انتقال یک ردیف `ad_status_history` و لاگ A می‌سازد؛ شکست لاگ بحرانی → rollback انتقال.
- E-T03: دو درخواست هم‌زمان `submit` برای یک آگهی → یک نتیجه؛ دومی پیام «قبلاً ارسال شده» و وضعیت دوبار تغییر نمی‌کند.
- E-T04: تغییر مستقیم `status` خارج از `AdStateMachine` در کد پیدا نشود (تست معماری).

**ایجاد و اعتبارسنجی**
- E-T05: کاربر suspended نمی‌تواند draft بسازد.
- E-T06: ذخیره draft ناقص موفق؛ submit ناقص خطای فیلدی.
- E-T07: مدل متعلق به برند دیگر رد شود.
- E-T08: `year` شمسی ۱۳۳۹ رد، ۱۴۰۴ قبول؛ میلادی ۱۹۵۹ رد؛ `year_outside_model_range` به F اطلاع شود.
- E-T09: `condition=zero` → mileage اجباراً 0 و `body_condition` نادیده.
- E-T10: `price_type=call` با قیمت پر رد؛ `fixed` بدون قیمت رد؛ قیمت زیر `ads.price.min` رد.
- E-T11: `installment` بدون `down_payment` رد؛ `cash` با `down_payment` رد.
- E-T12: توضیحات با ارقام فارسی نرمال شود؛ `<script>` حذف؛ خروجی صفحه escape باشد.
- E-T13: توضیحات حاوی `۰۹۱۲ ۳۴۵ ۶۷۸۹` → `PHONE_IN_TEXT`؛ `t.me/x` → `URL_IN_TEXT`/`SOCIAL_HANDLE`؛ متن انگلیسی → `NOT_PERSIAN`؛ draft می‌ماند (با Fake Gate).
- E-T14: تصاویر کمتر از `min_images` → submit رد.

**ارسال**
- E-T15: Given submit موفق، Then وضعیت `pending_review` (**نه active**)، `review_mode=auto` (در `manual_only`: `manual`)، `pending_since` پر، عمومی نیست و `AdPendingReview` منتشر شود.
- E-T16: Given آگهی `pending_review/auto` و Gate=approve، When `ads:moderate-pending`، Then `active`، `first_published_at` پر، `expires_at = now + active_days`، anchor null، رویداد `AdVisibilityChanged(true)`.
- E-T17: Given Gate=review → `review_mode=manual` و همچنان `pending_review` (در صف ادمین)؛ Given Gate=reject → `rejected` با دلیل‌ها، `rejected_by=system`، anchor پر.
- E-T18: `checkLimits` exceeded → آگهی `draft` می‌ماند (نه rejected) و پیام شامل زمان.
- E-T19: ارسال مجدد `rejected` پس از ویرایش، `ad_revisions(kind=resubmit)` می‌سازد.
- E-T20: `title/slug` فقط در اولین ارسال ساخته می‌شود و بعدها تغییر نمی‌کند؛ `slug` فقط `[a-z0-9-]`.

**ویرایش**
- E-T21: ویرایش `brand_id` پس از اولین ارسال نادیده/رد؛ پیش از آن مجاز.
- E-T22: `row_version` قدیمی → «تغییر کرده، دوباره بارگذاری کنید».
- E-T23: Given آگهی active، When ویرایش هر فیلد مجاز (قیمت، کارکرد، توضیحات، تصویر...)، Then `pending_review` (T12)، revision ساخته، عمومی نیست (۴۰۴ موقت)، و `expires_at` **تغییر نکند**.
- E-T24: Given آگهی `pending_review`، When ویرایش/آپلود/حذف تصویر، Then رد (۴۰۳)؛ حذف آگهی مجاز.
- E-T25: تغییر توضیحات به متن با شماره تلفن → رد، چیزی ذخیره نشود.
- E-T26: ویرایش آگهی دیگری ۴۰۴ (نه ۴۰۳).

**تصاویر**
- E-T27: فایل `.php` با نام `a.jpg` و MIME جعلی رد شود.
- E-T28: تصویر دارای EXIF/GPS: پس از ذخیره، فایل خروجی بدون EXIF؛ چرخش درست اعمال.
- E-T29: تصویر بزرگ‌تر از `max_pixels` قبل از decode رد (بدون افزایش حافظه).
- E-T30: تصویر 300×200 رد (زیر حداقل ابعاد)؛ PNG واقعی قبول و WebP می‌شود.
- E-T31: نام فایل خروجی تصادفی، ۴۰ هگز؛ سه نسخه original/medium/thumb ساخته شود.
- E-T32: آپلود بیش از `max_images` رد؛ دو آپلود هم‌زمان نباید از سقف رد شوند (قفل).
- E-T33: حذف تصویر در آگهی active با رسیدن به کمتر از `min_images` رد.
- E-T34: دستور `ads:check-env` در محیط تست با WebP فعال/غیرفعال گزارش درست دهد.

**انقضا، تمدید، نردبان**
- E-T35: `ads:expire` فقط آگهی‌های سررسیدشده را منقضی کند؛ `ended_at = expires_at`؛ اجرای دوباره تغییری ندهد.
- E-T36: تمدید در `window_days` موفق؛ بعد از آن رد؛ `renewed_count` زیاد شود؛ `max_times` رعایت شود.
- E-T37: Given تمدید معتبر، Then `pending_review` (T7)؛ پس از تأیید، `expires_at = now + active_days`.
- E-T38: نردبان دوم در همان روز تهران رد؛ روز بعد (۰۰:۰۰ تهران) موفق؛ نردبان `expires_at` را تغییر ندهد.
- E-T39: نردبان آگهی غیر active رد.

**حذف، تاریخچه، پاک‌سازی**
- E-T40: حذف → status=deleted، `deleted_at` پر، فوراً از Query عمومی بیرون، رویداد visibility(false).
- E-T41: `AdHistoryQuery`: آگهی sold با anchor ۵ ماه قبل **دیده می‌شود**؛ با anchor ۷ ماه قبل **دیده نمی‌شود** ولی در دیتابیس هست؛ آگهی active قدیمی همیشه دیده می‌شود؛ آگهی deleted (با `withTrashed`) در محدوده ۶ ماه دیده می‌شود.
- E-T42: `AdPurger` آگهی با anchor **۲۵ ماه** قبل را پاک کند (رکورد، تصاویر، revisions، bumps، آمار، فایل‌ها)، `ad_status_history` بماند؛ آگهی با anchor ۲۳ ماه قبل، دارای legal hold یا active/pending را پاک نکند.
- E-T43: خطا در حذف یک فایل، purge را متوقف نکند؛ `sweep-orphans` بعداً فایل را پاک کند.
- E-T44: `ads:cleanup-drafts` پیش‌نویس قدیمی‌تر از TTL را deleted می‌کند و فعال‌ها را نه.
- E-T45: `ads:purge-images`: تصاویر آگهی شخصی منقضی پس از `retention.personal_image_days` فیزیکی پاک شوند.

**خروجی و امنیت**
- E-T46: `AdPublicResource` شامل `contact_phone`, `user_id`, `admin_note`, `reject_reason_*` نیست (تست allow-list با مقایسه کلیدها).
- E-T47: کاربر عادی به `AdAdminService`/مسیر ادمین دسترسی ندارد.
- E-T48: آگهی `pending_review/rejected/draft` در هیچ Query عمومی (`Ad::public()` scope) نیست.
- E-T49: هر `status_changed` به active/suspended/rejected لاگ بحرانی دارد؛ لاگ‌ها متن آگهی ندارند.
- E-T50: `ModerationGate` در `production` به `NullModerationGate` bind نشود (تست پیکربندی؛ اگر F آماده نیست، سرویس‌پرووایدر خطا بدهد).

**پیش‌نمایش، فهرست غیرفعال‌ها و تأیید سیستمی**
- E-T51: Given آگهی `expired/sold/deleted/suspended`، When `GET /panel/ads/{ad}` یا `/edit`، Then ریدایرکت به فهرست با پیام؛ مسیرهای `PUT`، تصاویر، `bump`، `mark-sold` → ۴۰۳.
- E-T52: Given فهرست پنل، Then ردیف غیرفعال فقط شامل تصویر کوچک، عنوان، وضعیت، تاریخ‌ها، (برای suspended/rejected) دلیل عمومی و سه عدد آمار است؛ هیچ لینک ویرایش یا صفحه جزئیات ندارد.
- E-T53: Given آگهی `expired` در مهلت، Then دکمه تمدید در ردیف کار می‌کند؛ برای `sold/deleted/suspended` تمدید وجود ندارد.
- E-T54: Given «ثبت آگهی مشابه»، Then پیش‌نویس جدید با کپی فیلدها (فیلدهای قفل قابل‌تغییر)، تصاویر فقط در صورت وجود فایل، آگهی اصلی دست‌نخورده، و سقف‌های F اعمال می‌شود.
- E-T55: Given استثنا در ارزیابی یک آگهی، Then آگهی `pending_review` می‌ماند و اجرای بعد دوباره تلاش می‌کند؛ بقیه آگهی‌های همان اجرا پردازش می‌شوند.
- E-T56: Given آگهی `auto` که بیش از `ads.auto_review_max_minutes` منتظر مانده، Then به `manual` منتقل شود.
- E-T57: Given `ads.moderation_mode=manual_only`، Then Job هیچ آگهی را active نکند؛ فقط ادمین.
- E-T58: Given دو اجرای هم‌زمان Job، Then هر آگهی یک‌بار پردازش شود (یک ردیف تاریخچه).
- E-T59: Given آگهی `pending_review` (حتی بعد از ویرایش)، Then در Query عمومی و sitemap نیست و G پاسخ ۴۰۴ موقت می‌دهد، نه ۴۱۰.
- E-T60: Given ویرایش بدون تغییر واقعی مقدارها، Then وضعیت، revision و `row_version` تغییر نکند.
- E-T61: Given `retention.ads_server_months=24`، Then کاربر حذف‌شده‌ای که هنوز آگهی دارد پاک نشود.
- E-T62: Given ادمین با `ads.review`، When تأیید آگهی `auto` پیش از Job، Then T3 با actor=admin و لاگ بحرانی؛ Job بعداً آن را دوباره پردازش نکند.
- E-T63: Given هر مسیر کد (تست معماری)، Then هیچ انتقال مستقیم `draft/rejected → active` وجود ندارد (به‌جز T14 ادمین).

**Seeder توسعه:** `AdDemoSeeder` (۲۰۰ آگهی ساختگی در همه وضعیت‌ها و سن‌های مختلف anchor) برای تست دستی J/G/L. فقط در `local`.

---

## ۱۵. خارج از دامنه (ساخته نشود)
تشخیص آگهی تکراری و محاسبه سقف‌ها (F)، فهرست/صفحه عمومی/فیلتر/sitemap/۴۱۰ (G)، امتیاز و برچسب (H)، صفحه «آگهی‌های من» (J؛ فقط Query)، پرداخت/پکیج (M)، اعلان پیامکی انقضا، ویدیو، ویرایش گروهی، آپلود از لینک، تصاویر ۳۶۰، چت، پیشنهاد قیمت.

## ۱۶. ابهام‌های باز (قبل از ساخت جواب دهید)
1. **مدت فعال بودن** ۳۰ روز؛ تمدید رایگان با `window_days=30` و `max_times=0` (نامحدود): تأیید؟
2. **«تأیید سیستم»**: خودکار (قواعد F + Job هر دقیقه) با صف دستی برای مشکوک‌ها **[فرض]**، یا همه‌چیز دستی (`manual_only`)؟ و حداکثر زمان انتظار خودکار (`ads.auto_review_max_minutes` = ۱۵)؟
3. **قیمت:** `negotiable` و `call` مجاز باشند؟ (روی سئو، ممیزی قیمت غیرعادی، و رتبه اثر دارد)
4. آگهی **deleted** در تاریخچه ۶ ماهه کاربر (تب آرشیو) دیده شود یا بلافاصله ناپدید شود؟
5. **تمدید زودهنگام** (قبل از انقضا، مثلاً ۳ روز مانده) مجاز باشد؟
6. `ads.min_images`: ۳ **[فرض]**. با توجه به رایگان بودن و جذب کاربر، ۱ یا ۲ هم قابل‌قبول است؟
7. فیلدهای اختیاری مرحله بعد (بیمه، شماره شاسی/پلاک، تعداد صاحبان، وضعیت فنی): الان خارج؟ (پیشنهاد: بله.)
8. **تقویم سال**: کاربر انتخاب کند یا از مدل (D) تعیین شود؟ (پیشنهاد: پیش‌فرض از D، قابل تغییر برای وارداتی.)
9. **[حقوقی]** `retention.personal_image_days` = ۳۰، `retention.ads_server_months` = **۲۴** (تصمیم مالک)، و اعلام در سیاست حریم خصوصی. توصیه: `retention.audit_months` را هم ≥ ۲۴ بگذارید تا لاگِ آگهی زودتر از خودِ آگهی پاک نشود.
10. تصویر اصلی (`original` بعد از تغییر اندازه) عمومی باشد یا فقط medium/thumb؟ (پیشنهاد: original عمومی در حد 1600px برای صفحه آگهی؛ سایز اصلی کاربر ذخیره **نمی‌شود**.)
11. حداکثر پیش‌نویس هم‌زمان هر کاربر (۱۰ **[فرض]**).
12. SLA بررسی دستی (برای پیام کاربر و گزارش): ۲۴ یا ۴۸ ساعت؟
13. ویرایش آگهی `active`: صفحه تا تأیید از نتایج برداشته می‌شود (۴۰۴ موقت). آیا در P1 گزینه `keep_old` (نمایش نسخه قبلی تا تأیید) می‌خواهید؟
14. **سقف‌ها و قواعد F** که E به آن وابسته است (daily/active/interval، تکراری، قیمت غیرعادی): سند F قبل از لانچ نهایی شود.
15. آگهی `suspended` در فهرست مالک با دلیل عمومی دیده شود (پیشنهاد: بله) یا فقط «تعلیق شده»؟
16. «ثبت آگهی مشابه» برای آگهی‌های غیرفعال (P1): تصاویر کپی شوند یا کاربر دوباره آپلود کند؟ (پیشنهاد: فقط اگر فایل‌ها هنوز هستند)
