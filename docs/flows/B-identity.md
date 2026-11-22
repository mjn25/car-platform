# بخش B: هویت و حساب کاربری: مشخصات تفصیلی

> نسخه سند: 2.0 | وابستگی: A | مصرف‌کننده: C، E، F، H، I، J، K، L
> **[فرض]** = تصمیم من، نیازمند تأیید | **[حقوقی]** = با وکیل نهایی شود
> ادمین‌ها در این بخش نیستند (جدول و گارد جدا در C). ایجنت: آنچه «ممنوع» است را نساز؛ ابهام را قبل از کد بپرس.

---

## ۱. هدف و مرز
**هست:** ثبت‌نام و ورود **فقط با موبایل + OTP**، نوع کاربر، پذیرش مستند شرایط، نشست، پروفایل، وضعیت حساب.
**نیست:** رمز عبور، ایمیل، شبکه اجتماعی، احراز هویت مدارکی (I)، سقف آگهی (F)، پنل ادمین (C).

## ۲. زیربخش‌ها
| کد | زیربخش | خروجی قابل‌تست |
|---|---|---|
| B1 | OTP: تولید، ارسال، تأیید، محدودیت | کد درست وارد می‌شود، سقف‌ها کار می‌کنند |
| B2 | ثبت‌نام: تکمیل پروفایل اولیه | کاربر ساخته می‌شود |
| B3 | نوع کاربر | نوع ثبت و نمایش درست |
| B4 | پذیرش شرایط | ردیف مستند با هش متن |
| B5 | ورود، نشست، خروج، قفل | نشست امن |
| B6 | پروفایل | ویرایش مجاز فیلدها |
| B7 | وضعیت حساب | suspended/banned اعمال می‌شود |

## ۳. ورودی و خروجی بین بخش‌ها
**از A:** `Settings`, `AuditLogger`, `Normalizer`, `Phone`, `TermsService`, `RequestContext`.
**به بقیه (Contract عمومی `Identity\Contracts\UserDirectory`):**
`find(id)`, `findByPublicId(ulid)`, `typeOf(user)`, `isActive(user)`, `isVerified(user)`, و رویدادها: `UserRegistered`, `UserLoggedIn`, `UserStatusChanged`, `UserTypeChanged`, `TermsAccepted`.

---

## ۴. مدل داده

### ۴.۱ `users`
| ستون | نوع | قید | توضیح |
|---|---|---|---|
| id | bigint unsigned | PK | |
| public_id | char(26) | unique | ULID؛ در URL/ API عمومی |
| phone | char(11) | unique (**شامل ردیف‌های soft-deleted**) | نرمال‌شده `09xxxxxxxxx` |
| phone_verified_at | datetime | not null | همیشه پر (بدون OTP حساب ساخته نمی‌شود) |
| name | string(80) | null | نام نمایشی اختیاری (شخصی) |
| type | string(16) | not null | `personal|showroom|dealership|broker` |
| status | string(16) | not null, default `active` | `active|suspended|banned` |
| status_reason | string(500) | null | |
| status_changed_at | datetime | null | |
| city_id | unsigned bigint | null, FK(D) | |
| verification_status | string(16) | default `none` | `none|verified` (مالک: I) |
| last_login_at | datetime | null | |
| last_login_ip | string(45) | null | |
| created_at, updated_at | | | |
| deleted_at | datetime | null | soft delete |
ایندکس: `(type, status)`, `(created_at)`, `(verification_status)`.

**قاعده یکتایی شماره:** unique روی `phone` **بدون** در نظر گرفتن `deleted_at`. یعنی شماره کاربر حذف‌شده تا حذف نهایی (۱۲ ماه) رزرو است. دلیل: جلوگیری از دورزدن مسدودی با «حذف و ثبت‌نام مجدد». **[حقوقی/فرض]** **حذف نهایی کاربر فقط وقتی انجام می‌شود که هیچ آگهی‌ای از او باقی نمانده باشد** (آگهی‌ها طبق `retention.ads_server_months` = ۲۴ ماه پاک می‌شوند)؛ پس رزرو شماره عملاً تا پایان آن مهلت ادامه دارد.

### ۴.۲ `user_profiles` (فقط انواع تجاری؛ برای personal ردیف ساخته نمی‌شود)
| ستون | نوع | توضیح |
|---|---|---|
| user_id | PK, FK | |
| business_name | string(120) | **الزامی** برای showroom/dealership/broker |
| address | string(300) | الزامی برای showroom/dealership |
| city_id | FK(D) | الزامی |
| business_phone | string(20) null | **فقط ادمین** (C) ثبت می‌کند، پس از تأیید؛ کاربر نمی‌تواند |
| updated_at | | |

### ۴.۳ `otp_codes`
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| phone | char(11), index | |
| code_hash | char(64) | `HMAC-SHA256(phone|code, OTP_PEPPER)`؛ **متن کد ذخیره نمی‌شود** |
| expires_at | datetime | |
| attempts | tinyint unsigned default 0 | |
| consumed_at | datetime null | |
| invalidated_at | datetime null | با ارسال کد جدید |
| ip | string(45) | |
| created_at | | |
`OTP_PEPPER` در `.env` (۳۲ بایت تصادفی)؛ جدا از `APP_KEY`.
ایندکس: `(phone, created_at)`, `(created_at)`.

### ۴.۴ `terms_acceptances` (فقط‌افزودنی)
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| user_id | FK | |
| terms_document_id | FK(A) | |
| type, version | string | کپی برای خوانایی |
| body_sha256 | char(64) | **هش دقیق متنی که کاربر دید** |
| ip, user_agent | | |
| accepted_at | datetime(6) | |
unique: `(user_id, terms_document_id)`.
(ثبت `terms.accepted` در لاگ A هم انجام می‌شود.)

### ۴.۵ `sessions`
درایور نشست = `database` (جدول استاندارد لاراول با `user_id`) تا بتوان نشست‌های کاربر را فهرست/ابطال کرد.

---

## ۵. مسیرها (Routes) و قراردادهای HTTP

| متد | مسیر | Middleware | هدف |
|---|---|---|---|
| GET | `/login` | guest, noindex | فرم شماره |
| POST | `/auth/otp/send` | guest, throttle:otp-send | ارسال کد |
| GET | `/auth/otp/verify` | guest, requires session `otp.phone` | فرم کد |
| POST | `/auth/otp/verify` | guest, throttle:otp-verify | تأیید کد |
| GET | `/register/complete` | guest, requires session `reg.phone_verified` | فرم تکمیل |
| POST | `/register/complete` | guest, throttle:register | ساخت کاربر |
| POST | `/logout` | auth | خروج |
| GET | `/terms/accept` | auth | صفحه پذیرش مجدد |
| POST | `/terms/accept` | auth | ثبت پذیرش |
| GET | `/account/profile` | auth, terms.accepted | |
| PUT | `/account/profile` | auth, terms.accepted | |
| POST | `/account/sessions/logout-others` | auth, terms.accepted | خروج از سایر دستگاه‌ها |
| GET | `/terms`, `/privacy` | — | متن جاری (قابل ایندکس) |

همه POST/PUT با CSRF. پاسخ‌ها Blade (رندر سروری)، نه JSON.

### وضعیت میان‌مرحله‌ای (Session سمت سرور؛ **هرگز hidden input**)
| کلید نشست | معنی | انقضا |
|---|---|---|
| `otp.phone` | شماره‌ای که کد برایش ارسال شد | ۱۰ دقیقه |
| `reg.phone_verified` | `{phone, verified_at}` پس از تأیید OTP برای شماره جدید | ۱۰ دقیقه |
پس از ساخت کاربر یا انقضا، هر دو پاک می‌شوند.

---

## ۶. فلوهای تفصیلی

### B1-الف: ارسال OTP (`POST /auth/otp/send`)
**ورودی:** `phone` (متن).
**گام‌ها (به ترتیب؛ هر شکست، پیام خود را می‌دهد و ادامه نمی‌یابد):**
1. `Phone::normalize`. اگر `null` → خطای فیلد `phone`: «شماره موبایل معتبر نیست. مثال: 09123456789».
2. **قفل‌ها:** اگر شماره یا IP قفل است (`RateLimiter`/کلید `lock:phone:<hash>` یا `lock:ip:<ip>`) → «به‌دلیل تلاش‌های مکرر، تا چند دقیقه دیگر امکان درخواست نیست.» (زمان باقیمانده تقریبی).
3. **سقف‌ها** (به ترتیب): فاصله از آخرین ارسال این شماره < `otp.resend_cooldown_seconds` → «{n} ثانیه دیگر دوباره تلاش کنید»؛ سقف ساعتی شماره؛ سقف دقیقه‌ای و روزانه IP؛ سقف کل ساعتی (`otp.global_max_send_per_hour`) → پیام عمومی «سرویس موقتاً در دسترس نیست، چند دقیقه بعد تلاش کنید» + لاگ `otp.global_limit_hit`.
4. در تراکنش: همه کدهای فعال قبلی این شماره `invalidated_at=now`؛ تولید کد با `random_int(0, 999999)` و **صفرگذاری تا ۶ رقم**؛ ذخیره `code_hash`، `expires_at = now + otp.expire_seconds`، `ip`.
5. ارسال از طریق `SmsDriver` (رابط). قالب پیامک: «کد ورود شما: {code}\nاین کد را به هیچ‌کس ندهید.»
6. اگر ارسال شکست خورد: رکورد OTP `invalidated_at` می‌شود، شمارنده cooldown **ثبت نمی‌شود** (کاربر مقصر نیست)، پیام «ارسال پیامک ممکن نشد، دوباره تلاش کنید»، لاگ برنامه (بدون شماره کامل). دو شکست پیاپی → هشدار به مالک (در O).
7. `session['otp.phone'] = phone`، ریدایرکت به `/auth/otp/verify`.
8. لاگ `otp.sent` (`phone_hash` نه شماره).

**نکته ضد شمارش کاربران:** پاسخ و زمان برای شماره موجود و ناموجود یکسان است؛ در هر دو حالت OTP ارسال می‌شود. وضعیت (مسدود/تعلیق) فقط **بعد از تأیید OTP** نشان داده می‌شود.

**درایور:** `SmsDriver` با دو پیاده‌سازی: `LogSmsDriver` (فقط `local`/`testing`: کد را در لاگ محلی می‌نویسد؛ در production با این درایور برنامه بالا نیاید) و درایور واقعی سرویس‌دهنده (بعداً).

### B1-ب: تأیید OTP (`POST /auth/otp/verify`)
**ورودی:** `code` (۶ رقم؛ ارقام فارسی نرمال می‌شود). شماره **فقط از نشست**.
1. اگر `otp.phone` در نشست نیست/منقضی → ریدایرکت به `/login` با پیام «دوباره شماره را وارد کنید».
2. قفل‌ها را بررسی (مثل بالا).
3. آخرین OTP این شماره را بگیر که: `consumed_at IS NULL AND invalidated_at IS NULL`. نبود → «کد منقضی شده، کد جدید بگیرید».
4. اگر `expires_at < now` → همان پیام.
5. **افزایش اتمی تلاش:** `UPDATE otp_codes SET attempts = attempts + 1 WHERE id=? AND consumed_at IS NULL AND attempts < max` . اگر هیچ ردیفی تغییر نکرد → کد باطل («تعداد تلاش‌ها تمام شد، کد جدید بگیرید»).
6. مقایسه `hash_equals(code_hash, HMAC(phone|code))` (زمان‌ثابت).
7. **اشتباه:** «کد اشتباه است. {n} تلاش باقی مانده.»، لاگ `otp.verify_failed`، شمارنده خطای شماره/IP برای قفل (`otp.phone_fail_lock_threshold`، `otp.ip_fail_lock_threshold`)؛ رسیدن به آستانه → ایجاد قفل + لاگ `otp.locked`.
8. **درست:** `UPDATE ... SET consumed_at=now WHERE id=? AND consumed_at IS NULL` (اگر ردیف تغییر نکرد = رقابت دو درخواست؛ دومی رد شود). پاک‌کردن شمارنده‌های خطا.
9. پیدا کردن کاربر با شماره (شامل soft-deleted):
   - **وجود دارد و `active`** → B5 (ورود).
   - **وجود دارد و `suspended/banned`** → صفحه وضعیت با دلیل (`status_reason` عمومی‌شده) و راه تماس با پشتیبانی؛ نشست ساخته نمی‌شود.
   - **soft-deleted** → پیام «برای این شماره امکان ثبت‌نام خودکار وجود ندارد؛ با پشتیبانی تماس بگیرید.» (ادمین می‌تواند بازگردانی کند.)
   - **وجود ندارد** → `session['reg.phone_verified']` و ریدایرکت `/register/complete`.

### B2/B3/B4: تکمیل ثبت‌نام (`POST /register/complete`)
**ورودی:**
| فیلد | قانون |
|---|---|
| `type` | الزامی، یکی از ۴ نوع |
| `name` | personal: اختیاری، ۲–۸۰ نویسه؛ سایر: نادیده (از `business_name`) |
| `business_name` | الزامی برای تجاری، ۳–۱۲۰ |
| `address` | الزامی برای showroom/dealership، ۱۰–۳۰۰ |
| `city_id` | الزامی برای تجاری؛ اختیاری برای personal؛ باید در D موجود و فعال باشد |
| `accept_terms` | الزامی، `true` صریح (چک‌باکس بدون تیک پیش‌فرض) |
| `accept_privacy` | الزامی، `true` |
| `terms_document_id` / `privacy_document_id` | hidden از نسخه نمایش‌داده‌شده؛ سرور **بررسی می‌کند هنوز نسخه جاری است**؛ اگر در فاصله عوض شد → فرم دوباره با متن جدید |

**گام‌ها:**
1. وجود `reg.phone_verified` و انقضا (۱۰ دقیقه)؛ در غیر این صورت ریدایرکت به `/login`.
2. نرمال‌سازی و اعتبارسنجی فیلدها (بالا). متن‌ها با `Normalizer`، بدون HTML (`strip_tags`)، حذف نویسه‌های کنترلی.
3. در **یک تراکنش**: ساخت `users` (`phone_verified_at` از نشست، `public_id`) + `user_profiles` (برای تجاری) + دو ردیف `terms_acceptances` با `body_sha256`.
4. اگر unique شماره نقض شد (رقابت) → رفتار B1-ب بند ۹.
5. لاگ‌های بحرانی `user.registered` و `terms.accepted` (در همان تراکنش؛ شکست = rollback).
6. `session()->regenerate()`، `Auth::login($user)` (بدون remember)، پاک‌کردن `reg.phone_verified`، رویداد `UserRegistered`.
7. ریدایرکت به پنل با پیام خوش‌آمد.

**متن توضیح هر نوع (نمایش در فرم) [فرض، با وکیل/محصول نهایی شود]:**
| نوع | توضیح |
|---|---|
| شخصی | فروش خودروی شخصی خودم |
| نمایشگاه | نمایشگاه خودرو با آدرس مشخص |
| نمایندگی | نمایندگی رسمی یک برند |
| واسطه | فعالیت واسطه‌گری خودرو **[حقوقی: تعریف و مجاز بودن]** |
هشدار روی فرم: «اعلام نوع نادرست می‌تواند به تعلیق حساب منجر شود.»

### B5: ورود و نشست
1. شرط: `status=active`.
2. `session()->regenerate()` (جلوگیری از session fixation).
3. `last_login_at`, `last_login_ip` به‌روز؛ رویداد `UserLoggedIn`؛ لاگ `user.login`.
4. **نشست:** عمر = `auth.session_days` با تمدید فعالیت؛ کوکی `HttpOnly`، `Secure`، `SameSite=Lax`؛ بدون «مرا به خاطر بسپار» جدا (نشست طولانی همان کار را می‌کند).
5. **بعد از ورود:** `terms.accepted` middleware بررسی می‌کند (B4-ب).
6. **خروج:** `Auth::logout`، `invalidate`، `regenerateToken`، لاگ `user.logout`.
7. **خروج از سایر دستگاه‌ها:** حذف ردیف‌های جدول `sessions` همین `user_id` به‌جز نشست جاری.
8. **اگر وضعیت حساب در حین نشست تغییر کرد** (suspended/banned): Middleware `EnsureUserActive` در هر درخواست `status` را (از کش کوتاه ۶۰ثانیه‌ای یا مستقیم) بررسی و کاربر را خارج می‌کند. تغییر وضعیت توسط ادمین نشست‌های آن کاربر را فوراً حذف می‌کند.

### B4-ب: پذیرش مجدد
Middleware `EnsureTermsAccepted` روی همه مسیرهای `auth` **به‌جز** `/terms/accept`, `/terms`, `/privacy`, `/logout`:
1. `TermsService::pendingFor($user)` خالی نیست → ریدایرکت به `/terms/accept` با نمایش متن(ها).
2. POST: همان قاعده نسخه جاری و ثبت `terms_acceptances` + لاگ بحرانی.
3. مسیر مقصد اولیه در نشست ذخیره و بعد از پذیرش بازگردانده می‌شود (فقط مسیرهای داخلی؛ جلوگیری از open redirect).
4. اگر کاربر نپذیرد: فقط خروج. ساخت آگهی و ... ممکن نیست؛ آگهی‌های فعال او **تا زمان پذیرش همچنان نمایش داده می‌شوند** **[فرض/حقوقی]** (یا تعلیق بعد از N روز؟).

### B6: پروفایل (`PUT /account/profile`)
| فیلد | قابل‌ویرایش توسط کاربر؟ |
|---|---|
| name | بله (personal) |
| city_id | بله |
| business_name, address | بله، **ولی** تغییر در نمایشگاه/نمایندگی تأییدشده (`verified`) → ثبت لاگ و علامت «نیاز به بازبینی» برای ادمین **[فرض]** |
| business_phone | خیر (فقط ادمین) |
| phone | **خیر** (تغییر شماره خارج از دامنه) |
| type | **خیر** (درخواست تغییر: بند ۸) |
لاگ `user.profile_updated` با **نام فیلدهای تغییرکرده** نه مقادیر.

### B7: وضعیت حساب
| از | به | چه کسی | شرط | اثر |
|---|---|---|---|---|
| active | suspended | ادمین (مجوز `users.suspend`) | `reason` الزامی ≥ ۱۰ نویسه | نشست‌ها حذف؛ آگهی‌های فعال: طبق K (پیشنهاد: `suspended`) |
| suspended | active | ادمین | reason | |
| active/suspended | banned | مالک | reason | آگهی‌ها `suspended`، شماره رزرو دائمی |
| banned | suspended | مالک | reason | |
هر تغییر: رویداد `UserStatusChanged`، لاگ بحرانی، پیام به کاربر (در اولین ورود) با `status_reason` **نسخه کاربرپسند** (دلیل داخلی ادمین جدا از دلیل نمایشی: فیلد `status_reason_public` **[فرض]**).

---

## ۷. ماتریس دسترسی (Policy)

| عمل | مهمان | کاربر (خود) | کاربر دیگر | ادمین (با مجوز) |
|---|---|---|---|---|
| دیدن پروفایل خود | — | بله | — | — |
| ویرایش نام/شهر | — | بله | خیر | خیر (فقط از C با لاگ) |
| دیدن شماره کامل کاربر | — | شماره خود | خیر | بله، با لاگ `admin.viewed_user` |
| تغییر وضعیت | — | خیر | خیر | مطابق B7 |
| تغییر نوع | — | خیر | خیر | `users.change_type` با reason |

---

## ۸. تغییر نوع کاربر (بدون UI کاربر؛ فقط درخواست)
**[فرض]** کاربر در پنل «درخواست تغییر نوع» می‌دهد (جدول `user_type_requests`: user_id, requested_type, note, status, decided_by, decided_at). ادمین تأیید/رد می‌کند؛ تأیید → `UserTypeChanged` + لاگ بحرانی + محاسبه مجدد سقف‌ها (F). اگر این بخش در MVP نیست، ماژول را نساز و فقط ادمین از C نوع را تغییر دهد.

---

## ۹. امنیت و حریم خصوصی (خلاصه الزامات)
- OTP: `random_int`، هش HMAC، یک‌بارمصرف، انقضا، اتمی‌بودن شمارنده‌ها.
- هیچ‌جا کد OTP یا شماره کامل در لاگ برنامه/`audit_logs`/استثنا/پاسخ نباشد (جز `LogSmsDriver` در local).
- مسیرهای این بخش `noindex` و `Cache-Control: no-store`.
- پیام‌های خطا عمومی و بدون افشای وجود/عدم وجود حساب (قبل از تأیید OTP).
- فرم‌ها CSRF؛ نرخ‌ها با `RateLimiter` لاراول (کلیدهای ترکیبی IP+phone).
- گارد `web` و `admin` جدا؛ کوکی ادمین جدا.
- شماره در UI ادمین ماسک پیش‌فرض.
- از کاربر فقط: شماره، (اختیاری) نام، نوع، شهر، و برای تجاری نام کسب‌وکار/آدرس. **هیچ مدرکی گرفته نمی‌شود.**

---

## ۱۰. معیار پذیرش (تست‌ها: Given / When / Then)

**نرمال‌سازی و ارسال**
- B-T01: When `/auth/otp/send` با `۰۹۱۲۳۴۵۶۷۸۹`، Then شماره `09123456789` ذخیره شود.
- B-T02: شماره `0912345` → خطای فیلد، هیچ OTP ساخته نشود.
- B-T03: ارسال دوم قبل از cooldown → رد با ثانیه باقیمانده؛ ردیف OTP جدید ساخته نشود.
- B-T04: ارسال چهارم در ساعت برای یک شماره → رد؛ پنجمین درخواست IP در دقیقه → رد.
- B-T05: ارسال کد جدید، کد قبلی را `invalidated` کند؛ تأیید با کد قبلی رد شود.
- B-T06: Given `otp.global_max_send_per_hour` پر، Then پیام عمومی و `otp.global_limit_hit`.
- B-T07: Given SmsDriver خطا بدهد، Then OTP باطل و cooldown ثبت نشود.
- B-T08: پاسخ HTTP (status و ساختار) برای شماره موجود و ناموجود یکسان باشد.
- B-T09: در دیتابیس ستونی با متن کد وجود ندارد؛ `code_hash` برای یک کد و دو شماره مختلف متفاوت است.

**تأیید**
- B-T10: کد درست → `consumed_at` پر شود؛ استفاده دوباره همان کد رد شود.
- B-T11: کد منقضی (`expires_at` گذشته) رد شود.
- B-T12: ۵ کد غلط پیاپی → کد باطل؛ ششمین حتی با کد درست رد شود.
- B-T13: دو درخواست هم‌زمان با کد درست (تست رقابت) → فقط یکی موفق.
- B-T14: ۱۰ خطای تأیید در ساعت برای یک شماره → قفل `otp.phone_lock_minutes`؛ `otp.locked` لاگ شود.
- B-T15: ورود بدون `otp.phone` در نشست به `/auth/otp/verify` → ریدایرکت به `/login`.
- B-T16: نشست `otp.phone` بعد از ۱۰ دقیقه منقضی شود.

**ثبت‌نام و شرایط**
- B-T17: شماره جدید + OTP درست → دسترسی به `/register/complete`؛ بدون OTP → ریدایرکت.
- B-T18: ثبت‌نام بدون `accept_terms` رد شود؛ با آن، دو ردیف `terms_acceptances` با `body_sha256` درست و `users` ساخته شود.
- B-T19: showroom بدون `business_name` یا `address` رد شود؛ personal بدون نام موفق باشد.
- B-T20: وسط ثبت‌نام نسخه جدید شرایط منتشر شود (`terms_document_id` قدیمی) → فرم دوباره با متن جدید، کاربر ساخته نشود.
- B-T21: شکست لاگ بحرانی `user.registered` → rollback؛ کاربر ساخته نشود.
- B-T22: ثبت‌نام هم‌زمان با یک شماره → یک کاربر؛ دیگری به مسیر «وجود دارد» می‌رود.

**ورود و وضعیت**
- B-T23: کاربر `suspended` پس از OTP درست وارد نشود و پیام وضعیت ببیند؛ نشست ساخته نشود.
- B-T24: کاربر soft-deleted: پیام تماس با پشتیبانی؛ ثبت‌نام مجدد ممکن نباشد.
- B-T25: ورود موفق، شناسه نشست را عوض کند (regenerate).
- B-T26: ادمین `suspended` کردن کاربر → نشست‌های او در `sessions` حذف شود و درخواست بعدی‌اش ۴۰۳/ریدایرکت باشد.
- B-T27: کاربر با نسخه شرایط قدیمی (`requires_reacceptance=true`) به هر مسیر `auth` برود → ریدایرکت `/terms/accept`؛ `/logout` آزاد باشد؛ پس از پذیرش به مقصد اولیه برگردد؛ مقصد خارجی (`//evil.com`) نادیده گرفته شود.

**پروفایل و دسترسی**
- B-T28: تغییر `phone`/`type`/`business_phone` از فرم پروفایل نادیده گرفته شود (Mass assignment محافظت‌شده).
- B-T29: کاربر عادی `/admin/*` را ۴۰۳/۴۰۴ بگیرد؛ ادمین با گارد `web` وارد نشود.
- B-T30: لاگ `user.profile_updated` فقط نام فیلدها را دارد.

**لاگ و حریم**
- B-T31: در هیچ ردیف `audit_logs`، فایل لاگ برنامه (با `LogSmsDriver` غیرفعال)، یا پاسخ HTTP، کد OTP یا شماره کامل جز موارد مجاز نباشد (اسکن متن).
- B-T32: صفحات `/login`, `/auth/*`, `/register/*`, `/account/*` هدر `noindex` و `no-store` داشته باشند.

---

## ۱۱. خارج از دامنه
ورود با رمز/ایمیل/OAuth، تغییر شماره، حذف حساب توسط کاربر، احراز مدرکی (I)، پنل ادمین (C)، سقف آگهی و ممیزی (F)، اعلان‌های پیامکی غیر از OTP.

## ۱۲. ابهام‌های باز (قبل از ساخت جواب دهید)
1. **[حقوقی]** تعریف و مجاز بودن «واسطه»؛ متن توضیح انواع.
2. **[فرض]** شماره کاربر حذف‌شده/مسدود تا حذف نهایی رزرو است: تأیید؟
3. حذف حساب توسط کاربر: چه می‌کند؟ (آگهی‌ها حذف؟ شماره رزرو؟ چه مدت؟) **[حقوقی]**
4. کاربر نپذیرفته نسخه جدید شرایط: آگهی‌هایش تا کی نمایش داده شود؟ (پیشنهاد: ۳۰ روز، بعد تعلیق)
5. «درخواست تغییر نوع کاربر» در MVP باشد یا فقط ادمین؟
6. `status_reason_public` جدا از دلیل داخلی: تأیید؟
7. سرویس‌دهنده پیامک و قالب رسمی پیامک (برخی سرویس‌ها قالب ثبت‌شده می‌خواهند).
8. نمایشگاه با چند کارمند/چند شماره: فعلاً «یک شماره = یک حساب». تأیید؟
9. `auth.session_days=14`: تأیید؟ (طولانی‌تر = راحتی بیشتر، ریسک بیشتر)
10. نمایش وضعیت مسدودی بعد از OTP (افشای وجود حساب بعد از اثبات مالکیت شماره): تأیید؟
