# چک‌لیست راه‌اندازی (S16) — دیوار خودرو

> این سند گام‌های عملیاتی لانچ را از کد و اسناد موجود (A/B/C/E/J/M/N) جمع می‌کند. هر گام قابل اجرا روی هاست است؛ در سندباکس توسعه فقط ساختار و سوئیت تست تأیید شده است.

## ۱. پیش‌نیازهای هاست

| گام | توضیح | منبع |
|---|---|---|
| PHP 8.3+ + افزونه‌ها | pdo-mysql, mbstring, gd/imagick (تصاویر آگهی), sodium (IP sealed box) | A |
| MariaDB/MySQL | دیتابیس `car_app`؛ ترتیب مهاجرت‌ها: Core→Identity→Admin→Ads→Terms→Panels/Messages→Packages→Stats | مهاجرت‌های `database/migrations` |
| Redis یا درایور کش جایگزین | RateLimiter و کش تنظیمات؛ در سندباکس آرایه/دیتابیس | B |
| Cron یک‌خطی | `* * * * * cd /path && php artisan schedule:run` | A §۱۰ |
| کارگر صف | اگر SMS/P2 فعال شد؛ الان درایور sync است | — |
| بکاپ روزانه دیتابیس | `mysqldump --single-transaction car_app` خارج از کد روی هاست، با نگه‌داری حداقل ۷ روز و یک نسخهٔ خارج از سرور | عملیاتی |

## ۲. کلیدهای `.env`

| کلید | مقدار | توضیح |
|---|---|---|
| `APP_KEY` | ۳۲ بایت تصادفی | جدا از pepperها |
| `OTP_PEPPER` / `PHONE_PEPPER` / `STATS_PEPPER` / `IP_HASH_PEPPER` | هرکدام ۳۲ بایت تصادفیِ مستقل | هویت بازدیدکنندهٔ آمار فقط هش روزانه است |
| `AUDIT_IP_PUBLIC_KEY` | کلید عمومی sodium | رمز IP در لاگ حسابرسی |
| `PAYMENT_GATEWAY` | `fake` تا لانچ پرداخت؛ بعد از اینماد نام درگاه واقعی | M §6 — درگاه جعلی هرگز پول نمی‌گیرد |
| `FAKE_GATEWAY_OUTCOME` | `ok` | فقط برای توسعه/تست |
| `SMS_DRIVER` | `log` | تا قرارداد پیامک |
| `ADMIN_HOST` | زیردامنهٔ پنل ادمین | C §5 |
| `CSP_ENABLED` | `true` روی لانچ | هدرهای امنیتی |

## ۳. گام‌های مهاجرت

```bash
php artisan migrate --force
php artisan db:seed --force          # نقش‌های ادمین، کاتالوگ برند/مدل، پلن‌ها و plan_prices
php artisan config:cache && php artisan route:cache && php artisan event:cache
php artisan ads:check-env            # گام پیش از لانچ: کلیدهای ناقص را گزارش می‌دهد
php artisan admin:create-owner       # مالکِ C §6.2 — ★ owners.manage
```

## ۴. وضعیت صادقانهٔ لانچ

| کلید تنظیم | مقدار لانچ | تأثیر |
|---|---|---|
| `payments.enabled` | **false** | صفحهٔ ارتقا با برچسب «به‌زودی»؛ هیچ سفارش/پرداختی ساخته نمی‌شود؛ طرح آزمایشی نمایشگاهی با ۱۰۰ اعتبار بالابر فعال است (M §4.3) |
| `features.sms_notify_enabled` | false | امکان sms_notify granted ولی بی‌صدا |
| `stats.enabled` | **true** | beacon فعال؛ کلید اضطراری خاموش‌کردن سریع |
| `terms.version` | نسخهٔ حقوقی نهایی | [حقوقی] وکیل متن را تأیید کند |

## ۵. زمان‌بندی‌های ثبت‌شده (`routes/console.php`)

- حسابرسی: `audit:verify` روزانه ۰۳:۳۰، `audit:replay` هر ۱۰ دقیقه، `audit:prune` ماهانه.
- آگهی: `ads:expire` هر ۱۰ دقیقه، `ads:cleanup-drafts` ساعتی، `ads:pending-sla-report` روزانه ۰۸:۳۰، `ads:purge-images` روزانه ۰۴:۳۰، `ads:sweep-orphans` هفتگی.
- پرداخت/امکانات (M): `payments:reconcile` و `orders:expire` هر ۱۰ دقیقه، `entitlements:tick` هر ۵ دقیقه، `ads:auto-bump` روزانه (ساعت از `features.auto_bump_hour` تهران)، `subscriptions:tick` ساعتی.
- آمار (N): `stats:purge-dedupe` ساعتی.
- همهٔ Jobها با `withoutOverlapping` و ایدمپوتنت.

## ۶. دود آزمایشی لانچ (Smoke)

1. ثبت‌نام با OTP + پذیرش قواعد؛ محدودیت‌های نوع کاربر فعال.
2. ثبت آگهی → تصاویر → ارسال → صف پادرمیانی → فعال‌شدن.
3. صفحهٔ عمومی آگهی: beacon نمایش/بازدید ثبت می‌شود؛ «نمایش شماره» فقط از endpoint آمار؛ شماره در HTML نیست.
4. ارتقای آگهی با `payments.enabled=false` → پیام «پرداخت هنوز فعال نیست» و بدون ردیف سفارش.
5. پنل ادمین: ورود دومرحله‌ای، زنجیرهٔ حسابرسی سبز (`audit:verify`)، کارت هشدار امنیتی.
6. صفحهٔ آمار مالک: سه کارت با «آمار تقریبی است».

## ۷. رول‌بک

- هر مهاجرت دارای `down` است؛ بازگشت با `php artisan migrate:rollback --step=N`.
- کلید اضطراری آمار: `stats.enabled=false` (بدون دیپلوی).
- درگاه جعلی را روی لانچ به هیچ‌وجه فعال نگه دارید؛ `PAYMENT_GATEWAY=fake` فقط توسعه.

## ۸. معلومات باز برای لانچ واقعی

1. [بسته‌شده] مهاجرت روی MariaDB سندباکس اجرا و تأیید شد: همهٔ مهاجرت‌ها به ترتیبِ ثبت‌شده بالا آمدند، اجرای دوباره `migrate --force` با «Nothing to migrate» به پایان رسید (idempotent). روی هاست واقعی همین دستورها باید روی دیتابیس خالی از صفر اجرا شود.
2. درگاه پرداخت واقعی با شمارهٔ شبا/حساب تجاری بعد از اینماد بسته می‌شود؛ فقط قرارداد `PayGateway` آماده است.
3. فرستندهٔ SMS واقعی (P2) هنوز درایور log دارد؛ پرچم `features.sms_notify_enabled` خاموش می‌ماند.
4. اسمارتبک‌ها: [حقوقی] متن حریم خصوصی باید جملهٔ «شمارش آمار بدون کوکی و با هش روزانه» را صریح داشته باشد (N §15.7).
