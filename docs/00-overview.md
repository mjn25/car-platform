# نقشه کلی سندها (نمودارهای درختی)

> وضعیت: **✅ نوشته‌شده** | **⬜ هنوز نوشته نشده**
> نمودارهای `mermaid` در GitHub/GitLab و بیشتر ویرایشگرهای Markdown نمایش داده می‌شوند؛ نسخه متنی هر کدام هم هست.

---

## ۱. درخت پوشه سندها

```
docs/
├── 00-overview.md                    ← همین فایل
├── flows/                            ← «چطور کار می‌کند» (سطح پیاده‌سازی)
│   ├── A-core.md              ✅     هسته
│   ├── B-identity.md          ✅     هویت و حساب
│   ├── C-admin.md             ✅     داشبورد و دسترسی ادمین
│   ├── D-catalog.md           ⬜     کاتالوگ خودرو
│   ├── E-ads.md               ✅     آگهی
│   ├── F-moderation.md        ⬜     ممیزی و سقف‌ها
│   ├── G-public-seo.md        ⬜     نمایش عمومی و سئو
│   ├── H-ranking.md           ⬜     رتبه‌بندی
│   ├── I-verification.md      ⬜     احراز هویت
│   ├── J-user-panel.md        ⬜     پنل کاربر
│   ├── K-reports.md           ⬜     گزارش تخلف و مسدودی
│   ├── L-legal-retention.md   ⬜     حقوقی و نگهداری
│   ├── M-billing.md           ⬜     پکیج و پرداخت
│   ├── N-stats.md             ✅     آمار هر آگهی (N1)؛ آمار کل سایت (N2) ⬜
│   ├── O-operations.md        ⬜     بکاپ، هاست، استقرار
│   └── P-blog.md              ⬜     وبلاگ (صفحات مدیریت در C ✅)
├── stories/                          ← «چه کسی چه چیزی را چرا می‌خواهد»
│   ├── README.md              ✅     DoD، اسلایس‌ها، قالب پرامپت
│   ├── A-core.stories.md      ✅     ۷ استوری
│   ├── B-identity.stories.md  ✅     ۱۲ استوری
│   ├── C-admin.stories.md     ✅     ۳۰ استوری
│   ├── N-stats.stories.md     ✅     ۱۰ استوری (N1)
│   └── E-ads.stories.md       ✅     ۲۴ استوری
└── decisions/                        ← ثبت تصمیم‌های معماری
    └── 001-tech-stack.md      ✅     استک فنی
```

---

## ۲. درخت بخش‌ها و زیربخش‌ها

```
پلتفرم آگهی خودرو
│
├── A  هسته ✅
│   ├── A1 قراردادهای فنی و ساختار ماژول‌ها
│   ├── A2 نرمال‌سازی فارسی (ارقام، حروف، شماره موبایل)
│   ├── A3 تنظیمات (رجیستری تایپ‌دار + تاریخچه)
│   ├── A4 لاگ حسابرسی (فقط‌افزودنی + زنجیره هش)
│   ├── A5 شرایط و حریم خصوصی (نسخه‌بندی + هش)
│   └── A6 زمینه درخواست، هدرهای امنیتی، Jobها
│
├── B  هویت و حساب ✅
│   ├── B1 OTP (تولید، ارسال، تأیید، سقف‌ها)
│   ├── B2 ثبت‌نام
│   ├── B3 نوع کاربر (شخصی/نمایشگاه/نمایندگی/واسطه)
│   ├── B4 پذیرش شرایط (و پذیرش مجدد)
│   ├── B5 ورود، نشست، خروج، قفل
│   ├── B6 پروفایل
│   └── B7 وضعیت حساب (active/suspended/banned)
│
├── C  داشبورد و دسترسی ادمین ✅
│   ├── C1 احراز ادمین: ایمیل + رمز + 2FA، نشست
│   ├── C2 نقش‌ها و مجوزها
│   ├── C3 قواعد مشترک (دلیل، تأیید، Re-auth، ماسک، export)
│   └── C4 صفحات (خانه، آگهی، کاربر، تنظیمات، شرایط، لاگ، ادمین‌ها، ...)
│
├── D  کاتالوگ خودرو ⬜  (برند، مدل، تیپ، شهر، رنگ)
│
├── E  آگهی ✅
│   ├── E1 مدل داده و ماشین حالت
│   ├── E2 فرم و ارسال (Submit)
│   ├── E3 تصاویر
│   ├── E4 ویرایش و نسخه‌ها
│   ├── E5 انقضا، تمدید، نردبان
│   ├── E6 فروخته‌شد، حذف، تاریخچه، پاک‌سازی
│   └── E7 رویدادها، لاگ، خروجی عمومی
│
├── F  ممیزی و سقف‌ها ⬜  (تکراری، سقف روزانه/فعال، فاصله ثبت، قیمت غیرعادی)
├── G  نمایش عمومی و سئو ⬜  (فهرست، فیلتر، URL، sitemap، schema، ۴۱۰)
├── H  رتبه‌بندی ⬜  (امتیاز، برچسب ویژه/تأییدشده)
├── I  احراز هویت ⬜  (ثبت نتیجه تأیید، بدون ذخیره مدرک)
├── J  پنل کاربر ⬜  (آگهی‌های من، تاریخچه ۶ ماهه)
├── K  گزارش تخلف و مسدودی ⬜
├── L  حقوقی و نگهداری ⬜  (درخواست قضایی، خروجی مشروط، حذف نهایی آگهی ۲۴ ماهه)
├── M  پکیج و پرداخت ⬜  (ساختار آماده، خاموش تا اینماد)
├── N  آمار ◐  (N1 آمار هر آگهی ✅ | N2 آمار کل سایت ⬜)
├── O  عملیات ⬜  (بکاپ، سخت‌سازی هاست، استقرار، چک‌لیست لانچ)
└── P  وبلاگ ⬜  (مقاله، نظرات، آمار؛ صفحات مدیریت در C ✅)
```

---

## ۳. درخت جزئیات هر بخش نوشته‌شده

### بخش A
```
A-core
├── جدول‌ها: settings, settings_history, audit_logs, audit_chain_head,
│            audit_chain_checkpoints, terms_documents
├── سرویس‌ها: Settings, AuditLogger, RequestContext, Normalizer,
│             TehranClock, TermsService, Phone
├── Middleware: RequestContext, SecurityHeaders, NoIndexForPrivate, ForceHttps
├── Jobها: audit:verify, audit:replay, audit:prune, model:prune
├── رجیستری تنظیمات: otp.*, auth.*, ads.*, retention.*, payments.*, rank.*, limits.*
├── کاتالوگ رویدادهای لاگ (~۲۵ رویداد؛ بحرانی/غیربحرانی)
├── تست‌ها: A-T01 … A-T24
└── استوری‌ها: US-A-01 … US-A-07
```

### بخش B
```
B-identity
├── جدول‌ها: users, user_profiles, otp_codes, terms_acceptances, sessions
├── مسیرها: /login, /auth/otp/send, /auth/otp/verify, /register/complete,
│           /logout, /terms/accept, /account/profile, /account/sessions/logout-others
├── فلوها
│   ├── B1-الف ارسال OTP
│   ├── B1-ب تأیید OTP
│   ├── B2/B3/B4 تکمیل ثبت‌نام
│   ├── B4-ب پذیرش مجدد
│   ├── B5 ورود/نشست/خروج
│   ├── B6 پروفایل
│   └── B7 وضعیت حساب
├── Contract خروجی: UserDirectory + رویدادها
├── تست‌ها: B-T01 … B-T32
└── استوری‌ها: US-B-01 … US-B-12
```

### بخش C
```
C-admin
├── جدول‌ها: admins, admin_sessions, roles/permissions (spatie), review_claims,
│            admin_notes, reason_templates
├── احراز: ایجاد مالک (artisan) → ورود → 2FA → نشست → Re-auth → بازیابی
├── نقش‌ها: مالک | مدیر محتوا | پشتیبان | ناظر  (ماتریس ۲۰+ مجوز)
├── قواعد مشترک: دلیل اجباری، پنجره تأیید، Re-auth، ماسک، export، هم‌زمانی، bulk
├── صفحات: C0 خانه، C1 صف بررسی، C2 آگهی‌ها، C3 بازبینی پس‌از‌انتشار،
│          C5 کاربران، C8 کاتالوگ، C9 تنظیمات، C10 شرایط، C11 لاگ،
│          C14 ادمین‌ها، C15 حساب من (+ اسکلت K، I، L، N، O)
├── تست‌ها: C-T01 … C-T69
└── استوری‌ها: US-C-01 … US-C-30
```

### بخش E
```
E-ads
├── جدول‌ها: ads, ad_images, ad_status_history, ad_revisions, ad_bumps
├── وضعیت‌ها: draft, pending_review, active, rejected, expired, sold, deleted, suspended
├── انتقال‌ها: T1 … T14
├── فلوها
│   ├── ایجاد پیش‌نویس
│   ├── ارسال (Submit): قفل → اعتبارسنجی → محتوا → سقف → pending_review
│   ├── ارزیابی سیستمی (Job هر دقیقه): approve | manual | reject
│   ├── ویرایش (همیشه pending_review؛ بدون انتشار فوری)
│   ├── تمدید، نردبان
│   ├── فروخته‌شد، حذف
│   └── تصاویر: finfo → ابعاد → re-encode → WebP → ۳ اندازه
├── Contractها: ModerationGate (F)، AdCounter، AdHistoryQuery،
│               AdPublicResource، AdAdminService، AdPurger
├── Jobها: ads:expire, cleanup-drafts, purge-images, sweep-orphans, pending-sla-report
├── تست‌ها: E-T01 … E-T50
└── استوری‌ها: US-E-01 … US-E-24
```

---

## ۴. درخت منوی داشبورد

```
داشبورد (خانه)
├── آگهی‌ها
│   ├── صف بررسی                  ads.review
│   └── همه آگهی‌ها               ads.view
├── کاربران
│   ├── همه کاربران               users.view
│   └── درخواست تغییر نوع         users.change_type [P2]
├── گزارش‌ها                      reports.view      ⬜ K
├── احراز هویت                    verification.*    ⬜ I
├── محتوا
│   ├── کاتالوگ خودرو             catalog.manage
│   └── شرایط و حریم خصوصی        terms.manage
├── حقوقی                         legal.*           ⬜ L
├── لاگ و ممیزی
│   ├── لاگ حسابرسی               audit.view
│   └── وضعیت زنجیره لاگ          audit.view
├── آمار                          stats.view        ⬜ N
├── تنظیمات
│   ├── تنظیمات سایت              settings.view / edit
│   ├── قالب دلایل                settings.edit
│   └── سیستم (سلامت، بکاپ)       settings.view     ⬜ O
├── مدیریت ادمین‌ها               admins.manage
└── حساب من (رمز، 2FA، نشست‌ها)
```

### دسترسی هر نقش به منو
```
مالک         ← همه
مدیر محتوا   ← آگهی‌ها، گزارش‌ها، کاتالوگ، تنظیمات (فقط‌خواندن)، آمار
پشتیبان      ← کاربران، آگهی‌ها (فقط‌خواندن)، گزارش‌ها، احراز (ثبت)، آمار
ناظر         ← فقط مشاهده‌ی آگهی/کاربر/گزارش/آمار
```

---

## ۵. گراف وابستگی (ترتیب ساخت)

فلش یعنی «پیش‌نیاز ← وابسته». خاکستری = سند هنوز نوشته نشده.

```mermaid
graph LR
  A[A هسته ✅] --> B[B هویت ✅]
  A --> C[C ادمین ✅]
  B --> C
  C --> D[D کاتالوگ ⬜]
  A --> E[E آگهی ✅]
  B --> E
  D --> E
  E --> F[F ممیزی ⬜]
  A --> F
  E --> G[G نمایش و سئو ⬜]
  D --> G
  B --> I[I احراز ⬜]
  C --> I
  E --> H[H رتبه ⬜]
  I --> H
  B --> J[J پنل کاربر ⬜]
  E --> J
  E --> K[K گزارش ⬜]
  B --> K
  C --> K
  A --> L[L حقوقی ⬜]
  C --> L
  E --> L
  B --> M[M پرداخت ⬜]
  E --> M
  E --> N[N آمار ⬜]
  G --> N
  O[O عملیات ⬜]

  classDef done fill:#d4edda,stroke:#2e7d32,color:#000
  classDef todo fill:#eeeeee,stroke:#9e9e9e,color:#000
  class A,B,C,E done
  class D,F,G,H,I,J,K,L,M,N,O todo
```

نکته مهم: **E فقط به رابط `ModerationGate` وابسته است، نه به F.** وابستگی دوری ندارد.

**ترتیب ساخت:** A → B → C(پایه) → D → E → F → G → J → K → I → H → L → N → M → O

---

## ۶. ماشین حالت آگهی (E)

```mermaid
stateDiagram-v2
  [*] --> draft: ایجاد
  draft --> pending_review: ارسال (همیشه)
  rejected --> pending_review: اصلاح و ارسال مجدد
  pending_review --> active: تأیید سیستم (Job) یا ادمین
  pending_review --> rejected: رد سیستم یا ادمین
  active --> pending_review: هر ویرایش
  active --> expired: پایان مهلت (Job)
  expired --> pending_review: تمدید
  active --> suspended: تعلیق ادمین
  pending_review --> suspended
  suspended --> active: رفع تعلیق
  suspended --> rejected
  active --> sold: فروخته شد
  expired --> sold
  draft --> deleted: حذف / TTL
  rejected --> deleted
  pending_review --> deleted
  active --> deleted: حذف کاربر
  expired --> deleted
  suspended --> deleted
  sold --> [*]: حذف نهایی بعد از ۲۴ ماه
  deleted --> [*]: حذف نهایی بعد از ۲۴ ماه
  expired --> [*]: حذف نهایی بعد از ۲۴ ماه
```

**عمومی فقط `active` است.** بقیه وضعیت‌ها در G یا نیستند یا ۴۱۰ می‌دهند.

---

## ۷. چرخه عمر داده (۶ ماه نمایش / ۲۴ ماه نگهداری آگهی)

```
آگهی غیرفعال می‌شود  (expired/sold/deleted/rejected/suspended)
        │   retention_anchor_at = همین لحظه
        ▼
┌─────────────────────────┐   ۶ ماه   ┌──────────────────────────┐   ۲۴ ماه  ┌──────────────┐
│ در پنل کاربر دیده می‌شود │ ────────► │ در پنل کاربر دیده نمی‌شود │ ────────► │ حذف نهایی     │
│ + نگهداری در سرور        │           │ ولی در سرور هست          │           │ (AdPurger, L) │
└─────────────────────────┘           └──────────────────────────┘           └──────────────┘
   retention.user_view_months=6              retention.ads_server_months=24

تصاویر آگهی کاربر شخصی:  retention.personal_image_days = 30 (فیزیکی زودتر پاک می‌شود)
لاگ حسابرسی:             retention.audit_months = 24 (مگر legal hold)
```

---

## ۸. گردش ارسال آگهی (Submit)

```mermaid
flowchart TD
  S[کاربر: ارسال] --> L1[قفل ردیف آگهی و کاربر]
  L1 --> C0{هنوز draft/rejected؟}
  C0 -- نه --> R0[پیام: قبلاً ارسال شده]
  C0 -- بله --> V[اعتبارسنجی فیلدها و تصاویر]
  V -- خطا --> E1[آگهی draft می‌ماند + خطای فیلد]
  V --> CV[contentViolations]
  CV -- تخلف --> E1
  CV --> LM[checkLimits]
  LM -- سقف پر --> E2[draft می‌ماند + زمان بعدی]
  LM --> PR[pending_review: در انتظار تأیید]
  PR --> JOB[Job هر دقیقه: ads:moderate-pending]
  JOB --> EV[evaluate]
  EV -- approve --> AC[active]
  EV -- review --> MQ[صف دستی ادمین]
  EV -- reject --> RJ[rejected]
  MQ -- تأیید ادمین --> AC
  MQ -- رد ادمین --> RJ
```

---

## ۹. ورود کاربر (B) و ادمین (C)

```
کاربر:    شماره ─► نرمال‌سازی ─► سقف‌ها ─► OTP(هش) ─► پیامک
          ─► کد ─► (قفل؟) ─► اتمی‌سازی تلاش ─► مقایسه زمان‌ثابت
          ─► ┌ موجود+active ─► ورود
             ├ موجود+suspended/banned ─► صفحه وضعیت
             ├ soft-deleted ─► تماس با پشتیبانی
             └ جدید ─► تکمیل ثبت‌نام (نوع + پذیرش شرایط) ─► ساخت کاربر

ادمین:    ایمیل+رمز ─► (IP مجاز؟) ─► (قفل؟) ─► 2FA TOTP/کد بازیابی
          ─► نشست جدا (کوکی/جدول جدا) ─► Re-auth برای عمل حساس
```

---

## ۱۰. نقشه اسلایس‌های ساخت

```
S0  اسکلت + A(لاگ، نرمال‌سازی، هدرها)
S1  A(تنظیمات، شرایط)
S2  B(OTP، ثبت‌نام، ورود)
S3  B(پذیرش مجدد، پروفایل، وضعیت)  +  C(احراز ادمین، نقش‌ها)   ← پایه داشبورد
S4  C(خانه، کاربران، تنظیمات، لاگ، ادمین‌ها)
S5  D(کاتالوگ)  +  E(پیش‌نویس تا فعال، با NullModerationGate)
S6  E(تصاویر)  +  C(صف بررسی، آگهی‌ها)
S7  E(ویرایش، تمدید، نردبان، فروخته/حذف، تاریخچه)
S8  F  →  G  →  J
S9  K، I، H، L، N
S10 M (بعد از اینماد)  →  O (استقرار، چک‌لیست لانچ)
```
(شماره‌گذاری اسلایس‌ها در `stories/README.md` برای A/B/E است؛ این نقشه نمای کل با C، D و بخش‌های آینده را نشان می‌دهد و در صورت اختلاف، این فایل مرجع است.)
