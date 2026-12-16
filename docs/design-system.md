# دیزاین سیستم «دیوار خودرو» — نسخهٔ استک Laravel/Blade

> این سند، زبان طراحیِ سند مرجع (§۱ تا §۳۰ همان سند) را **عیناً از نظر مقادیر** به استکِ همین ریپو می‌آورد: **Laravel 12 + Blade (سرور-رندر، بدون SPA) + Tailwind CSS v4 (`@import "tailwindcss"` + `@theme`) از طریق Vite + JS خام**. هر مقدار عددی/رنگی/حرفی که در سند مرجع آمده، بی‌تغییر پذیرفته شده؛ فقط *وسیلهٔ اجرا* عوض شده است.
> قواعد کلی ریپو (DoD #5): هیچ متن فارسی داخل کد PHP/Blade؛ همهٔ رشته‌ها در `lang/fa/*.php`. کلاس‌های Tailwind روی عناصر مجازند.

## ۰) مپ استک مرجع ← استک ما

| در مرجع (Next.js) | در استک ما | جای فایل |
|---|---|---|
| `src/app/globals.css` | `resources/css/app.css` (فونت، `@theme`، توکن‌ها، کلاس‌های کمکی) | همان فایل؛ با `npm run build` |
| `src/app/layout.tsx` | `resources/views/layouts/app.blade.php` (ساخته می‌شود): `html lang="fa" dir="rtl"`، viewport، themeColor، Toaster | layouts |
| `next-themes` (`.dark`, attribute=class, light پیش‌فرض، بدون system) | `resources/js/design/theme.js` (~۱۵ خط): کلاس `.dark` روی `<html>` + `localStorage('theme')`؛ لایت پیش‌فرض؛ بدون تشخیص سیستم | design/theme.js |
| `sonner` (Toaster) | کامپوننت `<x-toast>` + `resources/js/design/toast.js` — همان هندسه/تم sonner | views/x/toast.blade.php |
| `framer-motion` | CSS transition/keyframe + `:active` اسکیل‌ها (§۸)؛ بدون JS انیمیشن کتابخانه‌ای | CSS |
| `zustand(persist)` | لازم نیست — state سمت سرور (سشن/DB)؛ فقط `theme` و `currency` در localStorage همان دو کلید مرجع | theme.js |
| `lucide-react` | مجموعهٔ SVG inline: `<x-icon name="…">` (sprite داخلی با همان نام‌ها و strokeWidth ها) | views/x/icon.blade.php |
| مجموعهٔ رسمی X (`x-icons.tsx`) | همان ۹ آیکون به‌صورت Blade partial تک‌رنگ `currentColor` | views/x/icons/*.blade.php |
| `@dnd-kit` | درگ چیدمان عکس‌ها/برندها با `SortableImg` جاوااسکریپت خام (K §dnd؛ Pointer Events + `draggable=false`) | design/dnd.js |
| SPA `page.tsx` + AnimatePresence | صفحه‌های کامل Blade؛ ترنزیشن ورود صفحه با CSS `@view-transition` (progressive) + keyframe ورود یک‌باره | app.css |
| `use client` | همهٔ Bladeها سرور-رندرند؛ JS فقط behavior (هپتیک/شیت/توست/فرمت زندهٔ قیمت) | design/*.js |
| `lib/format.ts` | PHP منبع حقیقت: `FaDigits::plain`، `TehranClock::toJalali` + `design/format.js` فقط برای ورودی زندهٔ قیمت (`sepDigits`) | Core/Support + js |
| `lib/profile-bg.ts` | `app/Modules/Core/Support/ProfileBg.php` + همان پالت hex8 | Core/Support |

**اصل میزبان:** ظرف واحد ۵۲۰px برای *همهٔ* صفحات (عمومی/پنل/نمایشگاه/مدیر)؛ صفحات جدولی مدیر هم در همان ظرف با کارت‌های ردیفی — نه جدول تمام‌عرض. این تنها قاعدهٔ چیدمان است که از مرجع عیناً می‌آید.

---

## ۱) فونت و تایپوگرافی (`resources/css/app.css` §font-face + @theme)

### فونت اصلی — IRANYekan (self-host، نسخهٔ FaNum)
| فایل (در `public/fonts/`) | بازهٔ font-weight مپ‌شده |
|---|---|
| `iranyekanweblightfanum.woff` | 100–349 |
| `iranyekanwebregularfanum.woff` | 350–460 |
| `iranyekanwebmediumfanum.woff` | 461–599 |
| `iranyekanwebboldfanum.woff` | 600–750 |
| `iranyekanwebextraboldfanum.woff` | 751–850 |
| `iranyekanwebextrablackfanum.woff` | 851–999 |

- ⚠️ **فعلاً هیچ فایل فونتی در ریپو نیست** — هر دو فونت باید vendor شوند (`public/fonts/`؛ ترجیح: ۶ فایل IRANYekan + `Vazirmatn-var.woff2`). تا پیش از vendor، fallback مرورگر کار می‌کند و سند به‌صورت تزریقی اعمال می‌شود.
- همه `font-display: swap` · fallback: **Vazirmatn** (`/fonts/Vazirmatn-var.woff2`، متغیر 100–900)
- توکن: `--font-sans: "IRANYekan", "Vazirmatn", system-ui, sans-serif`
- پایهٔ سند در `app.blade.php`: `html { direction: rtl; font-family: var(--font-sans); font-weight: 450; letter-spacing: 0; }`
- **توکن وزن‌ها (بازتعریف در `@theme inline` — عین مرجع):** `--font-weight-medium: 450` · `--font-weight-semibold: 650` · `--font-weight-bold: 650` → `font-medium`=۴۵۰ و `font-bold`/`font-semibold`=۶۵۰ («بدون bold خشن»). `font-extrabold`(۸۰۰) و `font-normal`(۴۰۰) دست‌نخورده.
- مصرف هدف در سورس ما (بعد از مهاجرت): `font-bold` برای تیترها/قیمت/عددها · `font-medium` برای لیبل‌ها/دکمه‌ها · `font-semibold` هم‌ارز bold.

### بلاک اجرایی در `app.css`
```css
@import "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));   /* معادل attribute="class"ِ next-themes */

@font-face { font-family: "IRANYekan"; src: url("/fonts/iranyekanweblightfanum.woff") format("woff"); font-weight: 100 349; font-display: swap; }
@font-face { font-family: "IRANYekan"; src: url("/fonts/iranyekanwebregularfanum.woff") format("woff"); font-weight: 350 460; font-display: swap; }
@font-face { font-family: "IRANYekan"; src: url("/fonts/iranyekanwebmediumfanum.woff") format("woff"); font-weight: 461 599; font-display: swap; }
@font-face { font-family: "IRANYekan"; src: url("/fonts/iranyekanwebboldfanum.woff") format("woff"); font-weight: 600 750; font-display: swap; }
@font-face { font-family: "IRANYekan"; src: url("/fonts/iranyekanwebextraboldfanum.woff") format("woff"); font-weight: 751 850; font-display: swap; }
@font-face { font-family: "IRANYekan"; src: url("/fonts/iranyekanwebextrablackfanum.woff") format("woff"); font-weight: 851 999; font-display: swap; }
@font-face { font-family: "Vazirmatn"; src: url("/fonts/Vazirmatn-var.woff2") format("woff2-variations"); font-weight: 100 900; font-display: swap; }
```

## ۲) چیدمان پایه
- ظرف ریشه در لایه‌اوت: `mx-auto min-h-dvh max-w-[520px] bg-cream` — همهٔ نوارهای ثابت/شیت‌ها هم `max-w-[520px]`
- پدینگ صفحات: عمومی `px-4` · سکشن‌های جزئیات `px-4 pt-2.5` (سکشن آخر `pt-4`)
- ارتفاع صفحات: هوم `pb-32` · سایر `pb-40` · جزئیات `pt-14` + (`pb-10` کاربر / `pb-28` مدیر) · ویزارد ثبت آگهی `pb-36`
- viewport در لایه‌اوت: `width=device-width, initialScale=1, maximumScale=1, userScalable=false` · themeColor لایت `#f4f4f6` / دارک `#0b0b10` (دو `<meta name="theme-color" media="…">`)
- body: `-webkit-tap-highlight-color: transparent; overscroll-behavior-y: none; transition: background-color .2s ease, color .2s ease`
- Toast (جایگزین sonner): ثابت پایین-وسط، `bottom: calc(92px + env(safe-area-inset-bottom))`، فونت ۱۴، همان تم §۲۵ · خارج از قاعدهٔ userScalable نیست
- safe-area نوارهای پایین: `pb-[max(env(safe-area-inset-bottom),10px)]` (نوارهای ثابت) · شیت‌ها `12px` · نوبار `2px`

## ۳) پالت رنگ — توکن‌های واقعی (در `@theme` تا utilities بسازند)

### مقیاس Neutral (Typo.MD، oklch)
| توکن | مقدار oklch | معادل hex |
|---|---|---|
| neutral-50 | `oklch(98.5% 0 0)` | #fafafa |
| neutral-100 | `oklch(97% 0 0)` | #f5f5f5 |
| neutral-200 | `oklch(92.2% 0 0)` | #e5e5e5 |
| neutral-300 | `oklch(87% 0 0)` | #d4d4d4 |
| neutral-400 | `oklch(70.8% 0 0)` | #a3a3a3 |
| neutral-500 | `oklch(55.6% 0 0)` | #737373 |
| neutral-600 | `oklch(43.9% 0 0)` | #525252 |
| neutral-700 | `oklch(37.1% 0 0)` | #404040 |
| neutral-800 | `oklch(26.9% 0 0)` | #262626 |
| neutral-900 | `oklch(20.5% 0 0)` | #171717 |
| neutral-950 | `oklch(14.5% 0 0)` | #0a0a0a |

### توکن‌های سمنتیک — لایت (`:root`)
| توکن | مقدار | نقش |
|---|---|---|
| `--color-cream` | `oklch(98.3% 0 0)` | بستر صفحه |
| `--color-paper` | `#ffffff` | سطح کارت (canvas) |
| `--color-soft` | `oklch(97% 0 0)` | ناوبری/چیپ/تراک سگمنت (neutral-100) |
| `--color-field` | `oklch(97% 0 0)` | اینپوت‌ها |
| `--color-edge` | `oklch(97% 0 0)` | خط ۱px کارت روی کارت سفید |
| `--color-line` | `oklch(92.2% 0 0)` | بوردر کنترل‌ها (neutral-200) |
| `--color-ink` | `oklch(20.5% 0 0)` | متن اصلی (neutral-900) |
| `--color-sub` | `oklch(55.6% 0 0)` | متن muted (neutral-500) |
| `--color-dim` | `oklch(70.8% 0 0)` | متن faint (neutral-400) |
| `--color-brand` | `#323232` | CTA اصلی — مشکی (۱۰٪ تیره‌تر از #383838) |
| `--color-brand-pressed` | `#3b3b3b` | حالت فشرده |
| `--color-onbrand` | `#ffffff` | متن/آیکون روی brand |
| `--color-pop` | `#0066ff` | تنها رنگ مجاز سیگنال تجاری (بج ویژه/پیشنهاد) |
| `--color-price` | `var(--color-ink)` | قیمت = جوهر |
| `--color-ok` / `--color-warn` / `--color-teal` | `oklch(20.5% 0 0)` | وضعیت‌ها (مونوکروم)؛ soft ها `rgba(23,23,23,.06)` |
| `--color-red` | `#ef4444` | فقط شمارنده‌ها (بج فیلتر/نوبار) |
| `--color-green` | `#1aba6b` | سبز فیلترها/چک‌باکس (رنگ دقیق مرجع) |
| `--color-green-soft` | `#e8f8f0` | پس‌زمینهٔ انتخاب سبز |
| `--color-on-green` | `#ffffff` | |
| `--color-blue` | `#2563eb` | بج تیک احراز · فاب تماس |
| `--color-on-blue` | `#ffffff` | |
| `--color-pill` | `oklch(98.6% 0 0)` | پیل فعال ستون‌های سال/قیمت |
| `--color-skel-a/--color-skel-b` | `oklch(92.2% 0 0)` / `oklch(97% 0 0)` | اسکلتون |

متغیرهای غیر-رنگی CSS (سایه/soft/شیشه) در `:root` جدا تعریف می‌شوند چون utilities نمی‌سازند: `--brand-soft: rgba(50,50,50,0.05)` · `--pop-soft: rgba(0,102,255,0.08)` · `--scrim: rgba(115,115,115,0.56)` · `--sh-card`/`--sh-sheet`/`--sh-seg` (§۵).

### توکن‌های سمنتیک — دارک (`.dark`) — عین مرجع
| توکن | مقدار | توضیح |
|---|---|---|
| `--color-cream` | `#0a0a0a` | بستر صفحه |
| `--color-paper` | `#1e1e1e` | کارت |
| `--color-soft` | `#262626` | تراک سگمنت |
| `--color-field` | `#2e2e2e` | اینپوت |
| `--color-edge` | `#2e2e2e` | |
| `--color-line` | `#333333` | hairline |
| `--color-ink` | `#ffffff` | |
| `--color-sub` | `#adadad` | muted |
| `--color-dim` | `#8a8a8a` | |
| `--color-brand` | `#ffffff` | **وارونگی قطبی** — CTA در دارک سفید |
| `--color-brand-pressed` | `#e0e0e0` | |
| `--color-onbrand` | `#141414` | |
| `--color-pop` | `#3d8bff` | soft: `rgba(61,139,255,.12)` |
| `--color-red` | `#ff6b6b` | |
| `--color-green` | `#4ade80` | soft: `rgba(74,222,128,.14)` · on-green: `#141414` |
| `--color-blue` | `#60a5fa` | on-blue: `#141414` |
| `--color-pill` | `#3a3a3a` | |
| `--color-skel-a/--color-skel-b` | `#242424` / `#2d2d2d` | |

- brand-soft/onbrand و ok/warn/teal دارک: `rgba(255,255,255,0.08)` / متن‌ها سفید یا `#141414` طبق مرجع.
- مپ سازگاری: `--color-primary=var(--color-brand)`، `--color-muted=var(--color-soft)`، `--color-destructive=var(--color-ink)` (دارک: سفید معکوس) — فقط برای سازگاری نام‌گذاری؛ مصرف جدید از توکن‌های اصلی.
- **اصل رنگی کلیدی (عین مرجع):** اپ مونوکروم است؛ سبز فقط «انتخاب» (فیلتر/چک)، قرمز فقط شمارنده، آبی فقط احراز، pop فقط سیگنال تجاری. در دارک همهٔ رنگ‌ها روشن‌تر و CTA وارونگی قطبی دارد.

## ۴) گوشه‌ها (radius)
| توکن/کلاس | مقدار | مصرف |
|---|---|---|
| `--radius-card` → `rounded-card` | **10px** | کارت‌ها |
| `--radius-md2` → `rounded-md2` | **10px** | فیلدهای فرم/ردیف‌ها |
| `--radius-sheet` | 24px | فوتر جوهری (24px دستی) |
| `rounded-full` | 999 | دکمه‌ها/پیل‌ها/فاب/آواتار |
| `rounded-t-[28px]` | 28px | سرِ Bottom Sheet |
| مقیاس پیش‌فرض v4 (بدون override) | xs=2 · sm=4 · md=6 · lg=8 · xl=12 · 2xl=16 | چیپ وضعیت `rounded-md` · کارت‌های داخلی `rounded-xl`/`rounded-2xl` |
| دلخواه | `rounded-[8px]` (BrandChip/GreenChip) · `rounded-[7px]` (Check) | |
| CSS ثابت | skel=12px · toast=16px · ink-footer=`24px 24px 0 0` | |

## ۵) سایه‌ها — «بدون سایه؛ لبه با hairline»
| توکن | لایت/دارک | کلاس |
|---|---|---|
| `--sh-card` | `0 0 0 1px var(--edge)` | `shadow-card` (کارت‌ها) |
| `--sh-sheet` | `0 0 0 1px var(--edge)` | `shadow-sheet` (BSheet) |
| `--sh-fab` | `0 0 0 1px var(--edge)` | (تعریف؛ فاب‌ها در عمل `shadow-seg`) |
| `--sh-seg` | لایت: `0 1px 3px rgba(23,23,23,.14), 0 1px 2px rgba(23,23,23,.1)` · دارک: `0 2px 10px rgba(0,0,0,.55)` | `shadow-seg` (فاب/دکمهٔ + نوبار) |

استثناها: درگ آیتم‌ها `shadow-xl` موقت · جداکنندهٔ کارت‌ها `border-b border-line/60` و `h-px bg-line/60`.
در Blade، سایه‌ها با `box-shadow: var(--sh-card)` روی کلاس‌های utility سفارشی (`shadow-card` و … در `@utility`) تعریف می‌شوند تا هر دو حالت لایت/دارک خودکار درست شوند.

## ۶) مقیاس متن — همهٔ اندازه‌های واقعی
| px | مصرف در صفحات ما (مپ از مرجع) |
|---|---|
| 22 | حرف آواتار حساب |
| 20 | عدد آمار داشبورد مدیر |
| 19 | تیتر صفحهٔ موفقیت ثبت آگهی |
| 18 | نام نمایشگاه در «درباره‌ما» |
| 17 | تیتر صفحات/شیت‌ها (هدر h-[49px]) |
| 16 | قیمت کامل + تیتر زیرصفحه‌های مدیر |
| 15 | تیتر سکشن‌ها + پیام‌های EmptyState |
| 14 | بدنه/ردیف‌های فرم/منوها |
| 13.5 | اینپوت‌ها، Btn md، لیبل‌های تماس |
| 13 | رایج‌ترین سایز بدنه (ردیف‌ها/آکاردئون/منو) |
| 12.5 | ثانویه (لیبل ویزارد، Seg، placeholder) |
| 12 | متادیتا/کادرها |
| 11.5 | ریز (چیپ برند هوم، «باز کردن همه») |
| 11 | خط اول کارت، تاریخ، شمارش |
| 11.875 | شعار پروفایل هوم |
| 10.5 | میکرو (بج فیلتر، شمارندهٔ دسته) |
| 10 | لیبل نوبار، لیبل آمار |
| 10.35 | نام مراحل پراگرس ویزارد |

خطوط (`leading-`): `leading-6` (بدنه‌ها) · `leading-7` (متن درباره‌ما/توضیحات) · `leading-4`/`leading-5` (ردیف‌ها) · `leading-[18px]` (لیبل ویزارد خالی) · `leading-[13px]` (لیبل نوبار) · `leading-[19px]` (شعار) · `leading-none` (نماد تومان/نام مرحله).

## ۷) آیکون‌ها
### مجموعهٔ رسمی X — SVG اختصاصی، تک‌رنگ `currentColor`
`XHome` · `XSearch` (viewBox ۲۰×۲۰ جمع‌شده دور گلیف) · `XHeart` · `XUser` · `XSettings` · `XPlusCircle` · `XClose` (16×16) · `XCheck` (11×8) · `XChevronDown` (16×16)
- قانون: همه outline-شکل با `fill=currentColor`؛ **هرگز پر نمی‌شوند** — فعال/غیرفعال فقط با رنگ جوهر.
- نوبار: `size-[23px]` با جبران اپتیکال k: home 1 · search 1 · favorites 1.02 · user 1.05 · settings 0.95 (وزن اپتیکال ≈۱۸٫۴px در رندر ۲۳px).
- نشان برند (نسخهٔ خنثی پس از حذف لوگوی PROZONE): گلیف خودرو در دایرهٔ `size-6 bg-brand text-onbrand` + نام سایت از lang (`x/brand-mark.blade.php`) — قفل لوگوی PROZONE حذف شد.
- **بج احراز VerifiedBadge:** مهر رنگی CSS-mask دو-لایه با `mask-composite: exclude/xor` → تیکِ سوراخِ شفاف؛ پیش‌فرض `var(--blue)`، `size-[18px]`؛ در هوم/پنل با رنگ نمایشگاه (`profileBadgeFill` یا `var(--green)`). اجرا: partial + دو `mask-image` با SVG data-URI — بدون وابستگی React.
- **BrandMark برندها — فاز دوم:** مرجع path توپر 24×24 دارد؛ در استک ما فعلاً آواتار حرف اول برند (`size-*` گرد `bg-field`) و بعداً مجموعهٔ SVG (تویوتا، مرسدس‌بنز، کیا، بی‌ام‌و، هیوندای، نیسان + فولکس‌واگن، هوندا) با همان سایزها (22.5/28/34/20) اضافه می‌شود. دادهٔ برند ما از ماژول E می‌آید.
- معادل‌های lucide (با همان نام و strokeWidth): `<x-icon name="Phone" class="size-[22px]">` … — لیست لازم: ArrowRight، ChevronLeft، ChevronDown، Check، X، Plus، Minus، Heart، Share2، MoreHorizontal، MoreVertical، Trash2، Pencil، Sun، Moon، Search، SlidersHorizontal، LoaderCircle، AlertTriangle، KeyRound، Phone، Fuel، Droplets، Leaf، PlugZap، Zap، Flame، DollarSign، CarFront، ImagePlus، Camera، Star، GripVertical، Pin، EyeOff، ListChecks، PartyPopper، Ban، CircleAlert. strokeWidth مرجع ۲ پیش‌فرض؛ صریح‌ها: 1.2/1.4/1.5/1.7/1.75/1.8/2.2/2.25/2.4/2.5/3/3.5 — «آیکون‌های بزرگ سبک‌تر» (۱٫۷–۱٫۸) در هایلایت جزئیات/سوخت.
- SVGهای اجتماعی (WhatsApp/Telegram) fill=currentColor، partial جدا.

## ۸) زبان حرکت و بازخورد لمسی
### Haptic (`window.haptic(ms)` → `navigator.vibrate`) — `design/haptic.js`، نقشهٔ عین مرجع
| ms | معنا | موردها |
|---|---|---|
| 4 | تپ ملایم کارت | باز شدن کارت آگهی (گرید/لیست) |
| 5 | تپ کنترل سبک | Chip/Seg/چیپ برند/آکاردئون/PickRow/رادیو/شیت‌ها/باز کردن فیلتر |
| 6 | تپ متوسط | Btn، توگل تم، Check، Switch، جستجو، NavItem، آیتم منو |
| 8 | قوی | فاب tel، قلب کارت، next ویزارد، پایان درگ |
| 10 | شروع درگ | چیدمان دستی/عکس‌ها |
| 12 | موفقیت | ورود موفق؛ افزودن به علاقه‌مندی (حذف=6) |
| 16 | پایان مهم | انتشار آگهی در ویزارد |

اتصال در Blade: `data-haptic="6"` روی کنترل‌ها؛ `haptic.js` یک listener delegate سراسری می‌بندد (`[data-haptic]`).

### Motion — CSS جای framer-motion
- **صفحه‌های Blade:** ترنزیشن ورود ویو یک‌باره: keyframe `page-in` (`opacity:0 → 1`، `translateY(6px) → 0`)، `duration 0.16s, ease [0.22,1,0.36,1]` (متغیر `--ease-outx`) — معادل همان initial/animate مرجع؛ «خروج» صفحه در SPA نداریم (بار کامل).
- **داخل صفحه:** `AnimatePresence`/spring ها به CSS دقیق برگردانده می‌شوند: spring 300/34 ≈ `240ms cubic-bezier(.22,1,.36,1)` (آکاردئون/کارت) · spring 500/22 ≈ `180ms cubic-bezier(.34,1.4,.64,1)` (پاپ تیک/قلب) · شیت 260/28 ≈ `220ms cubic-bezier(.32,.72,0,1)`. همهٔ spring ها در `app.css` با کلاس‌های `anim-pop` و… تعریف می‌شوند و *اسم* آن‌ها در کامنت کد با معادل مرجع می‌ماند.
- `whileTap: 0.98` → `active:scale-[0.98]` (کارت لیست 0.985، قلب ردیفی 0.8 با transition-scale، ShareBtn 0.85) — همان جدول active اسکیل مرجع (95 رایج · 0.97 · 0.96 · 0.98 · 0.985 · 0.99 · 90).
- Seg: پیل سفید با `transition-transform duration-200 ease-out` (بدون layoutId — همان ضدپرش) · حرکت RTL با `translateX(-idx*100%)` و `insetInlineStart:4px` — JS فقط `style` را می‌چیند (`design/seg.js`، ~۱۲ خط).
- duration ها: 200 (rotate شورون/سوییچ‌ها) · 300 (آکاردئون/موفقیت) · 1000 (تایمر رمز — linear) · 350 (دیل جستجو).
- Skeleton: کلاس `.skel` — `shimmer 1.4s infinite linear`، گرادیان \u0032\u0030\u0030٪، radius 12.
- اسکرول هوم (فشرده‌سازی اپ‌بار): `design/shrink.js` با rAF، پیشرفت `p=min(1,y/120)` — لوگو ۸۴→۵۶px، پدینگ ۱۲→۴px، تیتر ۱۷→۱۵٫۵ (lh ۲۸→۲۴)، شعار ۱۱٫۸۷۵→۱۰٫۴۵، توضیحات ۱۱٫۵→۱۰٫۱۲ — همان اعداد مرجع.

## ۹) اجزای پایه — Blade components در `resources/views/x/`

همه با همان کلاس‌ها و رفتار مرجع؛ مصرف: `<x-btn variant="primary" size="md" data-haptic="6">متن</x-btn>`.
هیچ‌کدام متن فارسی inline ندارند — متن/لیبل از slot یا `lang/fa` می‌آید.

### `x-btn`
- پایه: `relative inline-flex items-center justify-center gap-2 rounded-full font-medium transition-all select-none disabled:opacity-45 disabled:shadow-none active:scale-[0.97]` · همیشه haptic 6 (`data-haptic="6"`)
- سایزها: `sm: h-9 px-3.5 text-[12.5px]` · `md: h-[42px] px-4 text-[13.5px]` · `lg: h-[42px] px-6 text-[14px]`
- واریانت‌ها: `primary: bg-brand text-onbrand active:bg-brand-pressed` · `secondary: border border-line bg-paper text-ink active:bg-field` · `ghost: text-ink/80 active:bg-ink/5` · `success: bg-brand text-onbrand active:bg-brand-pressed` (مونوکروم!) · `danger: bg-destructive text-onbrand active:bg-destructive/90` · `dark: bg-ink text-cream active:opacity-90`
- loading → `<x-icon name="LoaderCircle" class="size-[18px] animate-spin">`

### `x-chip`
`inline-flex h-8 shrink-0 items-center gap-1 rounded-full border px-3 text-[12px] font-medium transition-colors active:scale-[0.97]` · haptic 5
- فعال tone ink: `border-ink bg-ink text-cream` · فعال tone soft: `border-transparent bg-field text-ink` · غیرفعال: `border-line bg-paper text-sub`
- onRemove فعال: دایرهٔ `size-4 bg-cream/25` + ✕ سفید 10×10

### `x-bdg` — `rounded-lg px-2 py-1 text-[11px] font-bold`
tones: `plain: bg-field text-sub` · `new: bg-brand text-onbrand` · `off: bg-field text-dim dark:bg-white/[0.15] dark:text-white` · `warn/teal: bg-{warn,teal}-soft text-{warn,teal}` · `bad: bg-brand-soft text-brand` · `solid: bg-ink text-cream`

### `x-check` (چک‌باکس سبز)
ردیف `min-h-12 rounded-xl px-2 gap-3 active:bg-field` · جعبه `size-6 rounded-[7px] border-2` · تیک‌شده `border-green bg-green text-on-green` + XCheck `size-4` پاپ (§۸) · لیبل `text-[13.5px] leading-6` · sub `text-[12px] text-dim` · haptic 6

### `x-switch-row`
ردیف `min-h-13 rounded-md2 border px-3.5 py-2.5` · فعال `border-brand/50 bg-brand-soft` / خاموش `border-line bg-paper` · آیکون‌خانه `size-9 rounded-md2` · لیبل ۱۳٫۵ medium (فعال `text-brand`) · sub ۱۱٫۵ · سوییچ `h-7 w-12 rounded-full` فعال `bg-brand`/خاموش `bg-line` · دسته `size-6 rounded-full bg-paper top-0.5` در RTL `right-0.5`/فعال `left-0.5` · spring 500/32 → CSS 180ms pop

### `x-pick-row`
`min-h-12 gap-3 px-4 py-2 active:bg-field` · جعبه‌دار: `rounded-md2 border bg-paper` (فعال `border-ink/50` / `border-line`) · bare: بدون جعبه · لیبل `w-20 text-[12.5px] font-medium text-sub` · مقدار `text-[14px] tnum` (انتخاب‌شده bold ink / خالی dim) · ChevronDown 18px

### `x-seg`
`relative flex rounded-full bg-soft p-1` · پیل سفید: `bg-paper dark:bg-[#333333] bottom-1 top-1 rounded-full` عرض `calc((100%-8px)/n)` · گزینه: `px-3 py-1.5 text-[12.5px] font-medium` فعال `text-ink`/غیرفعال `text-sub` · haptic 5 · حرکت با `design/seg.js`

### `x-car-img` / `.skel`
تصویر: container `bg-field` با `aspectRatio` پیش‌فرض **4/3** · fallback: گرادیان `from-field to-cream` + CarFront `size-10` dim ۱٫۵ · `loading="lazy"` + JS onError به فال‌بک
### `x-input2` / `x-textarea2`
اینپوت: `h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none transition-colors placeholder:text-sub focus:border-ink` (+error: `border-destructive` و پیام `text-[12px] text-brand` با AlertTriangle 3.5)
تکست‌اریا: `rounded-md2 border-2 border-transparent bg-field p-4 text-[14px] leading-7 placeholder:text-sub focus:border-ink resize-none`
### `x-section-title`
`mb-3 justify-between` + h2 `text-[15px] font-bold`
### FLAT_INPUT ویزارد
Input2 با `border border-line bg-transparent` (بدون بستر خاکستری) — همهٔ اینپوت‌های فرم آگهی.

## ۱۰) ناوبری پایین — شناور (partial `x/navbar.blade.php`)
- `<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-paper">` · ردیف `pb-[max(env(safe-area-inset-bottom),2px)]`
- مخفی در جزئیات و فرم‌های immersive (ثبت/ویرایش آگهی، چیدمان، برندها، آپشن‌ها، پروفایل مدیر)
- آیتم‌ها — مدیر: [خانه، مدیریت] + دکمهٔ وسط افزودن؛ کاربر عادی: [خانه، علاقه‌مندی، حساب]
- NavItem: `flex-1 flex-col py-[3px]` · جعبهٔ آیکون `h-7 w-[52px]` · آیکون `size-[23px]` فعال `text-ink`/خاموش `text-dim` · لیبل `mt-0.5 text-[10px] leading-[13px]` فعال `font-bold text-ink`
- بج شمارنده: `absolute -right-0.5 -top-0.5 z-20 min-w-[16px] rounded-full bg-red px-1 text-[10px] font-bold text-white tnum` + پاپ
- دکمهٔ «افزودن آگهی» مدیر: `mx-1 grid size-12 -translate-y-2.5 rounded-full bg-brand text-onbrand shadow-seg active:scale-95` + Plus size-6 strokeWidth 2.25
- فعال‌سازی آیتم: blade می‌داند کدام route فعال است (`request()->routeIs(...)` — جای usePathname)

## ۱۱) نوارهای بالا (در layouts/partialها)
| نوار | هندسه دقیق |
|---|---|
| اپ‌بار هوم | `header sticky z-30 border-b border-line bg-paper` · `top-0` (یا `top-11` زیر نوار مدیر/پیش‌نمایش) · ردیف `h-12 px-4 justify-between` · نشان برند خنثی: `x-brand-mark` (گلیف خودرو + نام سایت از lang) · ThemeToggle: `size-9 rounded-full bg-ink/5 text-ink` با Sun/Moon `size-[18px]` (دو SVG با `hidden dark:block`/`block dark:hidden`) |
| تاپ‌بار جزئیات | `fixed inset-x-0 top-0 z-40 bg-paper` · ردیف `h-14 max-w-[520px] px-3 gap-2` · بازگشت `size-10 rounded-full bg-field text-ink` + ArrowRight size-5 · تیتر «جزییات آگهی» `text-[15px] font-bold` · اشتراک/قلب `size-10 rounded-full bg-field` آیکون `size-[18px]` · قلب فعال `text-brand fill-brand/20` |
| هدر زیرصفحه‌ها | `sticky top-0 z-30 h-[49px] border-b bg-cream/95 backdrop-blur px-4` · بازگشت `size-9 bg-field` + ArrowRight size-5 · تیتر `text-[17px] font-bold` (ویزارد/چیدمان: `h-12`) |
| AdminBar / PreviewBar | `sticky top-0 z-40 border-b bg-paper/95 backdrop-blur` · ردیف `h-11 px-3` · قرص «حالت مدیر/نمای کاربر» `bg-brand px-2 py-0.5 text-[11px] font-bold text-onbrand` · BarBtn `min-h-9 px-3 text-[12px] font-medium text-sub` + icon size-4 · «بازگشت به حالت مدیر»: `ms-auto bg-brand` قرص + EyeOff 3.5 |

**لایه‌اوت‌ها:** `layouts/app.blade.php` (عمومی+پنل، نوباردار) · `layouts/immersive.blade.php` (فرم‌ها، بدون نوبار) — هر دو ظرف ۵۲۰ و فونت پایه را می‌چینند.

## ۱۲) هوم (`public/home.blade.php` بعد از مهاجرت) — جز‌به‌جز
- **بازطراحی US-ADM-03 (وایرفریم مالک)**: باند/کارت هویت با **هیروی متمرکز** عوض شد — لوگو `size-[64px] rounded-3xl bg-paper shadow-card ring-1` + تیتر `text-[22px] font-extrabold lg:text-[28px]` + شعار، همه مرکز در `max-w-3xl mx-auto`؛ **سرچ‌باکس بزرگ** `rounded-[22px] bg-paper p-3 shadow-card ring-1` با XSearch 20px + اینپوت `type=search h-11` placeholder `public.home_search_ph` + دکمهٔ `h-11 rounded-2xl bg-brand text-onbrand` — فرم GET به `/ads` با پارامتر `search` (AdPublicListing جستجوی عنوان/slug را با escape انجام می‌دهد)
- **۶ دسته‌بندی خودرو**: گرید `grid-cols-2 sm:grid-cols-3 lg:grid-cols-6` کارت‌های `h-[110px] lg:h-[150px] rounded-2xl` با گرادیان HSL قطعی بر اساس ایندکس (`hsl(idx*47 32% 92%) → +40`)، آیکون CarFront گوشهٔ چپ-بالا `text-ink/50`، نام فارسی ۱۴ bold + لاتین ۱۱ — لینک GET به لیست با `brand=slug`؛ منبع: ۶ برند فعال اول (`PublicHomeController::$categories`)
- **ناوبر دسکتاپ** (`x-app-bar`): لینک‌های درون‌خطی `hidden md:flex` (خانه/آگهی‌ها/وبلاگ/حساب) در کانتینر `max-w-5xl mx-auto`؛ موبایل همان نوبار شناور پایین را دارد
- واریان showroom (باند پروفایل/فاب تماس/کارت هویت با shrink) برای پنل نمایشگاه سر جایش است — این بازطراحی فقط هوم عمومی است
- **فاب تماس هوم** (فقط `showroom.phone`): `<a href="tel:..."> fixed bottom-[68px] left-4 z-30 size-[50px] rounded-full shadow-seg` · Phone size-[22px] · رنگ: `style="background: {{ $fabBg ?? 'var(--color-brand)' }}; color: {{ $fabOn ?? 'var(--color-onbrand)' }}"` (از `ProfileBg::badgeFill`) · `aria-label="{{ __('public.call_us') }}"` · haptic 8 · bottom-68 = نوبار ۵۲ + گپ ۱۶
- **باند پروفایل**: گرادیان تمام‌عرض `linear-gradient(to bottom, {profileBg} 0–25%, transparent 50%)`؛ پیش‌فرض `color-mix(in srgb, var(--color-soft) 70%, transparent)` — ProfileBg خروجی hex8 آماده می‌دهد
- **کارت هویت** (لمس → درباره‌ما): `flex items-center gap-3 rounded-2xl px-3 py-3 active:opacity-80` · لوگو `size-[84px] rounded-full bg-field ring-1 ring-line` (اسکرول→۵۶، با shrink.js) + فال‌بک CarFront size-6 · تیتر `text-[17px] font-bold leading-7` + VerifiedBadge · شعار `mt-0.5 text-[11.875px] leading-[19px]` رنگ `color-mix(in srgb, var(--color-dim) 72%, var(--color-ink) 28%)` · توضیحات `text-[11.5px] leading-[18.4px]` + truncate؛ سرریز: شورون size-4 strokeWidth 1.75 با rotate-180 باز/بسته (JS فقط وقتی `scrollWidth>clientWidth`)
- **ردیف کنترل** `px-4 pt-2.5 gap-2`: Seg هوم `h-[38px] flex-1` (همه/صفر/کارکرده) · جستجوی باز: `h-[38px] rounded-full bg-field px-3.5` + Search 16px + اینپوت ۱۳٫۵ + X size-4 (× اول پاک بعد بستن؛ دیلی ۳۵۰ms — فرم GET سرور) · دکمهٔ جستجو `size-[38px] rounded-full` فعال `bg-ink text-paper` / خاموش `border border-line bg-paper text-ink` + Search 17px · دکمهٔ فیلتر `h-[38px] rounded-full border px-3.5 gap-1.5` + SlidersHorizontal 17px + متن ۱۲٫۵ medium + بج شمارنده `min-w-[18px] bg-red text-[10.5px] font-bold text-white`
- **چیپ برند** (`x-brand-chip`): `h-7 rounded-[8px] border px-2 text-[11.5px] font-medium gap-1` · فعال `bg-ink text-cream` / خاموش `border-line bg-paper text-ink` · `max-w-[104px] truncate` · لینک GET با پارامتر برند (نه state کلاینت) · haptic 6
- جداکنندهٔ زیر برندها `h-px bg-line/60` · **گرید آگهی**: `px-4 pb-5 pt-3 dark:bg-white/[0.10]` + `grid grid-cols-2 gap-x-2 gap-y-3` · تیتر سکشن ۱۵ bold + شمارش ۱۲ dim tnum · اسکلتون: بار اول صفحه با `skeleton` پارشال ۶ کارت (aspect 4/3 + h-4/h-3/h-4)
- EmptyState: `py-14` آیکون size-14 ۱٫۲ · تیتر ۱۵ bold · زیرمتن ۱۳ dim · CTA پاک‌کردن `h-10 border rounded-full px-5 13px bold` / CTA مدیر `h-11 bg-brand text-onbrand 14px bold` — متن‌ها از `lang/fa/public.php`
- پایان لیست (pagination incremental): `py-5 text-[13px] font-medium text-ok` + تیک در دایرهٔ `size-4 bg-ok-soft`

## ۱۳) کارت آگهی (`x-car-card` / `x-car-card-list`)
- **CarCard** (گرید): `<article>` پاپ ورود (`opacity:0,y:12` → keyframe) · `cursor-pointer overflow-hidden rounded-card bg-paper shadow-card` (inactive: `opacity-75` + عکس grayscale) · haptic 4 · کل کارت `<a>` به جزئیات
  - عکس: x-car-img 4/3 · بج ناموجود بالا-راست `inset-x-2 top-2`
  - اکشن روی عکس پایین-چپ `bottom-2 left-2 gap-1.5`: مدیر `size-9 rounded-full bg-black/50 text-white backdrop-blur-sm` + MoreHorizontal 18 (haptic 6)؛ قلب کاربر: `size-9 bg-black/50` + Heart `size-[17px] fill-white` (haptic 8)؛ مهمان: Share `size-6 bg-paper ring-1 ring-line text-ink` + Share2 size-3 strokeWidth 2.2 — همه `data-stop` (توقف propagation با JS delegate)
  - متن: `p-3` — خط برند لاتین `text-[11px] font-semibold text-dim truncate bdi` · تیتر مدل `mt-px text-[13px] font-semibold leading-6` · متا `mt-0.5 text-[11px] text-dim tnum` = «سال · صفر|km کارکرد · زمان نسبی» (PHP می‌چیند — بدون مشکل hydration) · قیمت: PriceBlock compact
- **CarCardList** (ردیف): `flex items-center gap-3 rounded-card bg-paper p-3 shadow-card` · عکس `w-[112px] ratio 4/3 rounded-lg` · قلب ردیفی `size-9` + Heart `size-[21px] strokeWidth 1.8` (فعال `text-brand fill-brand`) · منو مدیر `size-8 text-dim`
- `cardTitle`: مدل بدون تکرار برند (PHP) · زمان نسبی سرور-رندر (FaDigits + TehranClock)

## ۱۴) بلوک قیمت (`x-price`)
- **compact (کارت)**: عدد `tnum text-[12px] font-bold leading-5 text-price` + واحد `text-[12px] font-normal text-ink` — فقط یک شاخص: usd-mode→دلار، وگرنه تومان
- **کامل (جزئیات)**: عدد `text-[16px] font-bold leading-6 text-price` + واحد `text-[12.5px] font-normal text-dim`
- **سوییچ تومان/دلار** (وقتی هر دو قیمت موجود): دو دایرهٔ `size-7 rounded-full` فعال `bg-green-soft text-green`/خاموش `bg-field text-dim` · دلار=DollarSign size-4 ۲٫۴ · تومان=حرف «ت» `text-[13px] font-extrabold` · haptic 6 · سوییچ با query param (حالت کاربر در سشن؛ جای zustand)
- «قیمت توافقی» وجود ندارد — تولید توافقی ممنوع (قواعد E)

## ۱۵) گالری و لایت‌باکس (`design/gallery.js` + بخش blade)
- اسلایدها: `aspect-[4/3] w-[91%] shrink-0 ps-4` (PEEK=0.91) · قاب `rounded-2xl bg-field` · snap: `.snapx` + `.no-scrollbar` · dir=rtl
- فلش‌ها (dir=ltr): `size-7 rounded-full bg-scrim text-white` + Chevron 16px — چپ=بعدی، راست=قبلی
- شمارنده: `bottom-3 left-[calc(9%+28px)] rounded-full bg-scrim px-2.5 py-1 text-[12px] font-bold text-white tnum` (فارسی «۱/۱۲» — FaDigits)
- لایت‌باکس: `fixed inset-0 z-[80] bg-black` · شمارنده بالا-چپ \u0031\u0034 bold white/90 · بستن `size-10 rounded-full bg-scrim` · درگ عمودی بستن (`offset.y>120` در gallery.js) · نوار بندانگشتی `size-14 rounded-lg border-2` فعال `border-brand`/خاموش `border-transparent opacity-60` (p-3 gap-2)
- تصاویر از `ImageStorage::url` (کش immutable هاست) — srcset نسخه‌ها طبق K

## ۱۶) آکاردئون مشخصات (`x-spec-accordion`) + جزئیات
- کانتینر: `overflow-hidden rounded-card bg-paper shadow-card`
- هدر: `py-2.5 ps-4 pe-3` — ListChecks `size-4 text-green strokeWidth 2.2` + «امکانات» ۱۳ bold · «باز/بستن همه» `px-2.5 py-1 text-[11.5px] font-bold text-sub`
- جداکننده‌ها: `mx-4 border-t border-line/50`
- دسته: `min-h-11 px-4 py-2.5` — ۱۴ bold + شمارندهٔ `rounded-full bg-field px-2 py-0.5 text-[10.5px] font-semibold text-dim tnum` · ChevronDown `size-5 text-dim rotate-180` (200ms) — `<details>`/`<summary>` بومی یا JS toggle
- آیتم‌ها: `min-h-9 gap-2.5 text-[13px]` — دارد: Check `size-[14px] text-green strokeWidth 2.25` · ندارد: Minus `size-[14px] text-red` + متن dim
- **Row مشخصات جزئیات**: `py-3 text-[13px] justify-between gap-3` · کلید `text-sub` · مقدار `font-bold truncate` (خالی: «وارد نشده» ۱۲ dim) · جداکننده `border-b border-line/60`
- **SectionHead**: `flex items-center gap-1.5 border-b border-line/60 pb-2.5` — آیکون size-4 text-green 2.2 + تیتر ۱۳ bold
- **StateChip**: `rounded-md bg-field px-2 py-0.5 text-[11px] font-bold text-sub`
- هایلایت‌های جزئیات: `grid grid-cols-4 rounded-card bg-paper p-4` — آیکون ۱۸ text-sub ۱٫۷ · مقدار `mt-1.5 text-[12px] font-bold tnum` · لیبل `text-[10px] text-dim`
- توضیحات: `whitespace-pre-line text-[13px] leading-7 text-sub`
- مرتبط‌ها: h2 ۱۳٫۵ bold · کاروسل `-mx-4 mt-3 flex gap-3 snapx scroll-px-4` · کارت `w-[210px] shrink-0`
- اسکلتون جزئیات: `aspect-square` + h-6/h-4/h-8 + `grid-cols-4 h-20 rounded-2xl`

## ۱۷) فاب تماس جزئیات + نوار مدیر
- **فاب جزئیات** (`!admin && phone`): `fixed bottom-6 left-4 z-30 size-[50px] rounded-full shadow-seg` + Phone size-[22px] · همان style هوم (هم‌رنگی R170 حفظ می‌شود — هر دو از ProfileBg)
- **نوار پایین مدیر** (جزئیات): `fixed inset-x-0 bottom-0 z-40 border-t border-line/60 bg-paper pt-2.5 pb-[max(env(...),10px)]` · سه Btn flex-1/flex-1/w-12 (secondary ویرایش · success فعال‌سازی · danger حذف Trash2 18px) — policy سمت سرور برای هر سه

## ۱۸) Bottom Sheet (`design/bsheet.js` + `x-sheet`) — الگوی واحد همهٔ شیت‌ها
- اجرا: `<div class="sheet" id="sheet-filter" hidden>` + `bsheet.js` (open/close، درگ، Esc، قفل اسکرول) — بدون کتابخانه
- پوسته: `fixed inset-0` با z قابل پاس (پیش‌فرض ۵۰؛ منو=55، فیلتر=50+تودرتو 57/58، ورود=60، رنگ/سال/کارکرد=57، مدل=58)
- backdrop: `bg-black/40 backdrop-blur-[2px]` (لمس=بستن)
- ورق: `absolute inset-x-0 bottom-0 mx-auto max-w-[520px] rounded-t-[28px] bg-paper shadow-sheet` + `pb-[max(env(safe-area-inset-bottom),12px)]` · ورود 220ms cubic-bezier(.32,.72,0,1) · درگ y: بستن با `offset.y>110 یا velocity.y>550`، elastic پایین 0.6
- دستگیره: `pt-2.5` + `h-1.5 w-10 rounded-full bg-line`
- عنوان: `px-5 pb-1 pt-3` + h2 `text-[17px] font-bold` · بستن `size-9 rounded-full bg-field text-sub` + XClose size-5
- بدنه: `thin-scroll px-5 py-3 overflow-y-auto overscroll-contain` · فوتر: `border-t border-line px-5 pt-3`
- قفل اسکرول بدنه: شمارندهٔ سراسری · Esc بستن · فوکوس اولین کنترل
- maxHeight های مصرفی: پیش‌فرض ۸۸٪ · برند/مدل ۸۰٪ · قیمت/سال/کارکرد ۹۲٪ · رنگ ۷۲٪
- شیت‌های ما (از مرجع): منوی کارت (۶ اکشن)، ویرایش سریع مدیر، فیلتر پیشرفته، برند/مدل، قیمت/سال/کارکرد، رنگ، نوع بدنه، سوخت — همه با این الگو

## ۱۹) سیستم رنگ پروفایل (`app/Modules/Core/Support/ProfileBg.php`) — منبع واحد بج/فاب/باند
- پالت (hex8، آلفای `0b` ≈ ۴٫۳٪): آبی `#3b82f60b` · سبز `#22c55e0b` · سرخ `#d92d2d0b` · نارنجی `#f973160b` · بنفش `#8b5cf60b` · فیروزه‌ای `#009CA60b` · زرد `#eab3080b` · سرمه‌ای `#142B4A0b` · طلایی `#C49A350b` · مشکی `#2021240b` · سفید `#ffffff0b`
- بدون انتخاب = سفید (پیش‌فرض رسمی)
- `ProfileBg::badgeFill(?string $bg): ?string`: استخراج base6 → اگر نامعتبر یا نزدیک سفید (r,g,b ≥ ۲۴۰) → `null` (فال‌بک: بج سبز تم `var(--color-green)`، فاب مشکی `var(--color-brand)`)؛ وگرنه رنگ توپر base
- مصرف‌ها: VerifiedBadge هوم/پنل، فاب هوم و فاب جزئیات (style مشترک)، گرادیان باند هوم؛ در پنل پروفایل نمایشگاه: دایرهٔ `size-8` دو-تُن مورب `linear-gradient(225deg, base 0–50%, hex8 50–100%)`، انتخاب `border-ink ring-2 ring-ink/40`، لیبل `text-[10px] leading-3.5`، ستون `w-[52px]`
- ذخیره در `showrooms.profile_bg` (مهاجرت جدید؛ مقادیر فقط از همین پالت — validation)

## ۲۰) شیت فیلتر پیشرفته — جزء به جزء
- شیت اصلی: عنوان «فیلتر پیشرفته» (`lang/fa/public.php`)، فوتر: `Btn flex-[2] نمایش نتیجه` (submit فرم GET) + `Btn ghost flex-1 پاک‌کردن همه` (لینک بدون پارامتر)
- **FilterRow**: `py-3.5 gap-3` — لیبل `text-[13px] font-medium text-ink` · مقدار `text-[12.5px] leading-5` (انتخاب‌شده `text-sub` / خالی `text-dim opacity-80`) + XChevronDown size-5 text-ink · ردیف‌ها: برند/قیمت/سال/کارکرد بدون خط؛ فقط دو جداکنندهٔ `h-px bg-line/60` (قبل سوخت و بدنه)
- **GreenChip** (نوع بدنه): `h-8 rounded-[8px] border px-3 text-[12px] font-medium gap-1.5` · فعال `border-green bg-green-soft text-ink` (+XCheck size-3) / خاموش `border-line bg-paper` (+Plus size-3 ۲٫۵) — متن مشکی می‌ماند
- **FuelCard** (نوع سوخت): `w-[76px] rounded-xl border py-2.5 gap-1.5` · آیکون `size-5 strokeWidth 1.8` · لیبل `text-[10.5px] leading-4` (فعال bold) · فعال `border-green bg-green-soft text-ink` · نقشه: petrol=Fuel · diesel=Droplets · hybrid=Leaf · phev=PlugZap · electric=Zap · bifuel=Flame
- **RangeField**: قاب `h-[52px] rounded-md2 border border-line bg-paper px-4` · لیبل خالی `top-[16px] text-[13px] leading-[18px] text-dim` → پر `top-[3px] text-[11px] leading-[13px]` (200ms) · اینپوت `h-[46px] text-[14px] font-bold text-center tnum` · دکمهٔ پاک `size-6 rounded-full bg-line/60` + XClose size-3
- **ستون‌های اسکرولی** (قیمت/سال/کارکرد): `max-h-[224px] no-scrollbar py-1` · آیتم ۱۴px tnum `rounded-md2` — خاموش `h-10 text-sub active:bg-soft` / فعال `h-8 bg-pill font-bold text-ink` · اسکرول به مرکز انتخاب بعد از ۳۸۰ms (bsheet.js)
- نردبان‌ها: قیمت `[۲٬۲٫۵٬۳٬۴٬۵٬۷٫۵٬۱۰] میلیارد` · سال ۲۰۲۶–۲۰۰۰ · کارکرد ۱۰ تا ۲۰۰ هزار + سوییچ «صفر km» (`h-6 w-11 rounded-full bg-brand/bg-line` + دسته `size-5 bg-white` در قاب `rounded-card bg-field px-3.5 py-2.5`، لیبل ۱۳٫۵ medium)
- **BrandTile**: `aspect-square rounded-xl border gap-2` · BrandMark 28 (فاز۲؛ فعلاً آواتار) · نام ۱۲ medium (فعال bold) · فعال `border-ink bg-soft text-ink` / خاموش `border-line/90 bg-paper`
- شیت برند: grid-cols-4 gap-2 (۸ برند اصلی) · ردیف مدل‌ها `rounded-md2 border px-3.5 py-3` (مقدار ۱۲٫۵ + شورون ۲۰) · شیت مدل: ردیف `text-[13.5px] px-3.5 py-3` فعال `border-green bg-green-soft font-bold` · فوتر هر دو: `Btn flex-[2] انتخاب (تعداد)` + `ghost flex-1 پاک‌کردن`
- منطق سنجاق «از/تا»: اگر «از» از «تا» جلو بزند طرف دیگر همراهی می‌کند (JS)؛ min/max سرور در نهایت مرتب می‌شوند
- نتیجه: فرم GET روی `/ads` — همهٔ فیلترها در query string (قابل اشتراک/کش)، بدون state کلاینت

## ۲۱) ثبت/ویرایش آگهی — ویزاردِ چندصفحه‌ای Blade (جای SPA ویزارد)
مرجع ۵ مرحله دارد (خودرو · قیمت · مشخصات · سلامت و امکانات · توضیحات و تصاویر). در استک ما هر مرحله یک صفحهٔ Blade با route پله‌ای (`/ads/new/{step}`) است؛ draft سمت سرور (وضعیت draft طبق E). صرفهٔ استک: اعتبارسنجی سرور + از دست‌نرفتن داده.

- **هدر هر مرحله:** `sticky top-0 z-30 h-12 border-b bg-cream/95 backdrop-blur` · بازگشت size-9 · تیتر ۱۷ bold truncate · شمارندهٔ مرحله `text-[12px] text-sub tnum` («مشخصات · ۳ از ۵»)
- **پراگرس سگمنتی** (partial `x/wizard-progress`، در سر همهٔ صفحات): فاصله ۱۴px از هدر و ۱۸px تا کارت
  - بولت `size-[14.36px] rounded-full` — گذشته: `bg-green text-on-green` + Check `size-[8.4px]` ۳٫۵ · فعلی: `bg-green ring-[2.52px] ring-green/20` + نقطهٔ `size-[5.04px] bg-paper` · بعدی: `border border-line bg-field`
  - خط اتصال: `-mx-4 mt-[6.43px] h-[1.5px] rounded-full bg-line` با fill سبز (width تا فعلی 100٪ / در حال رفتن 45٪)
  - ستون هر مرحله `w-[52px]` · نام زیر بولت `gap-[8px]` · `text-[10.35px] font-bold leading-none` (گذشته/فعلی ink، بعدی sub) · کلیک روی گذشته = بازگشت به آن مرحله (GET draft)
- **کارت فرم:** `rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card` (پدینگ یکسان همهٔ مراحل) · ترنزیشن ورود مرحله: keyframe x∓14px
- **Field:** `py-[9px]` (فیلد اول flushTop) · لیبل `mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink` — فواصل بین فیلدها ۱۸px
- **PickValue:** `min-h-[42px] rounded-md2 border border-line bg-transparent px-3.5 gap-2.5` · مقدار `text-[13.5px] font-semibold text-ink tnum` / placeholder `text-[13.5px] text-sub` · شورون XChevronDown size-5 (active ink / خاموش sub) · haptic 5 — باز شدن شیت (§۱۸)
- **انتخاب برند و مدل:** جستجو (فارسی/لاتین با `normFa` سرور؛ آیکون Search size-4 داخل Input2 `ps-10`) · ۸ برند اصلی grid-cols-4 کاشی‌دار (BrandTile — عین فیلتر) · «سایر برندها» با OptionRow · با انتخاب برند شیت مدل خودکار باز می‌شود (JS) · مدل فقط از فهرست (بدون افزودن آزاد) · فوتر: `flex-[2] انتخاب` + `ghost flex-1 پاک‌کردن`
- **OptionRow (شیت تک‌انتخاب):** `min-h-12 rounded-xl px-3.5 text-[14px]` فعال `bg-field font-medium` + دایرهٔ `size-5 bg-brand` با CheckIcon size-3 سفید ۳ / خاموش `border border-line size-5 rounded-full` · گزینهٔ «نمیدانم / بدون مورد» برای فیلدهای optional
- **شیت رنگ:** `grid grid-cols-3 gap-2` کارت `rounded-2xl border py-3.5 gap-2` · سواچ `size-9 rounded-full border border-line` + رنگ‌های §۲۷ · فعال: `border-green bg-green-soft` + تیک `size-[18px] rounded-full bg-scrim/60 text-white backdrop-blur-sm` CheckIcon size-2.5 (۴) · کارت «نامشخص» با Ban size-4 (پاک‌کردن) · لیبل `text-[11.5px] leading-4`
- **رنگ بدنه/داخلی در فرم:** سواچ ۲۰ (`size-5 rounded-full border border-line`) در leading ردیف PickValue
- **امکانات (OptionsAccordion):** کانتینر `rounded-md2 border border-line/30 bg-paper` · هدر عین آکاردئون جزئیات · ردیف «انتخاب همه» `min-h-11 px-4 text-[13px]` با چکِ گرد `size-5 rounded-full` فعال `bg-green text-on-green` · دسته‌ها `min-h-12` ۱۴ bold + شمارندهٔ سبز `bg-green-soft text-green text-[10.5px] font-bold px-2 py-0.5` («n مورد») · آیتم‌ها CheckRow `min-h-10 rounded-xl px-3 text-[13px]` (فعال font-medium) در `grid-cols-1 sm:grid-cols-2 gap-0.5`
- **نوع بدنه در ویزارد:** باتم‌شیت تک‌انتخاب (نه چیپ)؛ سوخت همان کارت‌های آیکونی فیلتر (76px)
- **قیمت:** توگل تومان/دلار با Seg · `USD_TO_TOMAN = 100_000` (ثابت P) · ورود دلاری → معادل زندهٔ `sepDigits(...)` تومان در `text-[12px] text-ok` (format.js) · «نمایش به کاربر»: دو ردیف رادیو (`rounded-xl border px-3.5 py-3 text-[13px]` فعال `border-green bg-green-soft font-bold` + رادیو `size-[18px] border-[1.5px]` نقطهٔ `size-2 bg-green`) → mode=toggle|usd · «توافقی» ندارد؛ قیمت الزامی
- **تصاویر:** حداکثر ۱۰ (آپلود هر دسته ۸ — مطابق K) · `grid grid-cols-3 gap-2` · دو دکمهٔ «از گالری/دوربین» `aspect-square rounded-xl border-2 border-dashed border-line text-sub` + ImagePlus/Camera size-6 (uploading: animate-pulse) + لیبل ۱۱ bold · SortableImg: ratio 1/1 rounded-xl · درگ (dnd.js خام): `z-50 scale-[1.04] shadow-xl` (haptic شروع ۱۰/پایان ۸) · بج «اصلی» `rounded-md bg-scrim px-1.5 py-0.5 text-[10px] font-bold text-white` · ستاره/حذف `size-7 rounded-full bg-scrim/70 text-white` آیکون size-3.5 · متن راهنما `mt-2.5 text-[11.5px] leading-6 text-sub`
- **نوار پایین:** `fixed z-40 border-t bg-paper/95 backdrop-blur pt-2.5 pb-[max(env(...),10px)]` · مرحلهٔ ۱: «ادامه» تمام‌عرض lg · ۲+: ۵۰/۵۰ «ادامه» (راست) + «ذخیره پیش‌نویس» (secondary، چپ) · آخر: «انتشار آگهی» + «ذخیره پیش‌نویس» · ویرایش فعال: «ذخیره تغییرات» تک‌دکمه · بازگشت فقط از بولت‌ها
- **اعتبارسنجی/پیام‌ها:** خطاها از سرور با flash → Toast سبز `toast-green` (§۲۵)؛ پیام‌ها مؤدبانه «لطفاً …» از `lang/fa/ads.php` · انتشار موفق → صفحهٔ Success
- **SuccessScreen (صفحهٔ `/ads/new/done`):** `min-h-dvh center max-w-[360px]` · دایرهٔ `size-24 bg-green-soft` + PartyPopper size-11 (انتشار) یا CheckIcon size-12 ۲٫۵ (پیش‌نویس) سبز · تیتر ۱۹ bold · متن ۱۳ leading-6 sub · دو Btn lg تمام‌عرض space-y-2

## ۲۲) ورود (`auth/*`) — جای login-sheet
- ورود دو مرحله‌ای ما: صفحهٔ شماره (`auth/login`) → صفحهٔ رمز/OTP (`auth/otp-verify`) — با همان زبان بصری:
- متن reason `text-[13.5px] leading-7 text-sub mb-4`
- اینپوت شماره: Input2 `pe-11 text-start tnum dir=ltr` + آیکون Phone `size-[18px]` در `right-4` · فیلتر ارقام فارسی→انگلیسی، حداکثر ۱۴ کاراکتر (JS) · placeholder «۰۹۱۲ ۱۲۳ ۴۵۶۷»
- قاب تایمر OTP: `rounded-xl bg-field px-3.5 py-2.5` — KeyRound size-4 + «رمز برای …» ۱۲٫۵ sub + قرص تایمر `px-2.5 py-1 text-[12px] font-medium tnum` (≤۲۰ ثانیه: `bg-brand-soft text-brand` / عادی `bg-paper text-sub`) · مدت معتبر ۱۲۰s (تنظیم B) · نوار پیشرفت `h-1 rounded-full bg-field` با fill `bg-brand`(≤20s)/`bg-ink/30` — `duration-1000 ease-linear` (شمارش JS از data-expires)
- دکمه‌ها تمام‌عرض mt-3 · «تغییر شماره» `py-2 text-[12.5px] text-dim` · ورود موفق: haptic 12 + فرود نقش‌محور (مدیر→admin، شخصی→panel، نمایشگاه→showroom) یا مقصد معلق (redirect intended)

## ۲۳) حساب / درباره‌ما / علاقه‌مندی
- **FavoritesView:** هدر h-[49px] + تیتر ۱۷ · چیپ‌های Chip (همه/صفر/کارکرده) · همیشه گرید دوستونه · خالی: قلب `size-20 text-line strokeWidth 1` در `size-24` + «هنوز خودرویی نپسندیده‌اید» ۱۵ bold + Btn «دیدن آگهی‌ها» mt-5 · اسکلتون `aspect-[3/4] rounded-card` ×۴
- **AccountView:** کارت پروفایل `rounded-card p-5 text-center shadow-card` · آواتار `size-16 rounded-full bg-brand-soft text-[22px] font-bold text-brand` (حرف اول) · نام ۱۶ bold · نقش ۱۲ dim · ردیف تم (min-h-14 ۱۴ medium + سوییچ `h-6 w-11` دسته `size-5 bg-white shadow` — theme.js) · MenuRow: `min-h-14 px-4 gap-3` آیکون size-5 text-sub + ChevronLeft size-4 dim · جداکننده `border-b border-line/60`
- **AboutView (ترتیب مرجع R164):** ۱ توضیحات (کارت `rounded-card p-4 shadow-card` متن `text-[14px] leading-8 text-sub`) ۲ آدرس ۳ ساعت کاری ۴ تماس/شبکه‌ها · کاور `aspect-[16/9] rounded-card shadow-card` · نام ۱۸ bold + شعار ۱۳ sub — دیتا از showroom (J)
- **ContactRow (الاین):** `min-h-14 gap-3 px-4` — آیکون‌خانه `size-9 rounded-full bg-field text-sub` (آیکون ۱۸) + لیبل `text-[13.5px] font-medium` + مقدار `text-[12px] text-dim tnum text-left truncate flex-1` + جای شورون همیشه رزرو (`size-4`) · لینک‌دار: ChevronLeft؛ نمایشی: placeholder span · لینک‌ها با `waLink`/`tgLink` (format)
- ~~ProzoneFooter~~ حذف شد (لوگوی PROZONE از دیزاین سیستم و تمام صفحات برداشته شده؛ خط اعتبار دیگر رندر نمی‌شود)

## ۲۴) داشبورد و زیرصفحه‌های مدیر
- **آمار:** `grid grid-cols-4 gap-2` کارت `rounded-2xl bg-paper p-3 text-center shadow-card border` — انتخاب‌شده `border-ink` + لیبل bold ink / بقیه `border-ink/40` · عدد `text-[20px] font-bold tnum` با tone (کل ink/فعال ok/غیرفعال dim/پیش‌نویس warn) · لیبل ۱۱ · کلیک=فیلتر لیست (query) · active:scale-[0.97]
- میانبرها: `grid grid-cols-2 gap-2` دو Btn (افزودن/چیدمان)
- ردیف آگهی: `rounded-2xl bg-paper p-2.5 shadow-card gap-3` · تصویر `w-14 ratio 1/1 rounded-xl` · تیتر ۱۳٫۵ bold · متا ۱۱٫۵ dim («فعال · ۲ ساعت پیش») · اکشن‌ها IconAct `size-8 rounded-lg bg-field text-sub` آیکون size-4 (خطر: text-brand) — ویرایش/فعال‌سازی/حذف/منو (MoreVertical)
- **چیدمان (ترتیب آگهی‌ها):** مرجع DnD دارد؛ در استک ما: درگ خام (dnd.js) روی گرید دوستونه هم‌سان هوم · کارت `rounded-card shadow-card` + عنوان ۱۲ bold p-2 + GripVertical size-4 · سنجاق: `size-6 rounded-full bg-scrim text-white` Pin size-3.5 fill-current · درگ: `z-50 scale-[1.05] shadow-xl` (haptic شروع ۱۰/پایان ۸) · ذخیره: POST ترتیب (K) · نوار پایین: `ghost لغو flex-1` + `success انجام شد flex-[2]` (فقط با تغییر)
- **برندها/آپشن‌ها:** ردیف `rounded-2xl p-3.5 shadow-card gap-3` · آواتار `size-11 rounded-full bg-field text-[14px] font-bold` · نام ۱۴ bold + لاتین ۱۱ normal dim bdi · ستارهٔ پیش‌فرض `size-9` (فعال `bg-warn-soft text-warn` + fill-warn) · حذف size-9 `text-brand` · فرم افزودن: `rounded-card p-4` دو Input2 grid-cols-2 + Btn w-full · آپشن: تب‌های دسته `rounded-full px-3.5 py-2 text-[13px] font-semibold` فعال `bg-paper text-ink`/خاموش `bg-field text-sub` (اسکرول افقی) · بج «مخفی» `rounded-md bg-line px-1.5 py-0.5 text-[10px] text-dim`
- **ProfileView (پنل نمایشگاه):** لوگو `size-20 rounded-full` + Btn sm secondary «تغییر لوگو» (آپلود `/panel/profile/logo` طبق K) · فرم با L (لیبل `mb-1.5 text-[13px] font-bold text-sub`) · شعار ≤۶۰ کاراکتر، توضیحات ≤۲۲۰ (شمارندهٔ `text-[11px] text-dim tnum text-left`) · پالت رنگ §۱۹ + توضیح ۱۱ leading-6 dim · پیش‌نمایش: `rounded-card border-2 border-dashed border-line p-4` · آواتار حلقهٔ `bg-gradient-to-tr from-brand to-ink p-[2px]` + `size-14 border-2 border-cream` · نوار ذخیره: `success w-full`

## ۲۵) Toast — جایگزین sonner (خودِ ساخته، تم عین sonner)
- اجرا: `<x-toast>` یک‌بار در لایه‌اوت + `design/toast.js` (صف، چاپ DOM، حذف خودکار) · `session('toast')` → flash سرور هم به همین صف می‌رود
- تم دستی (CSS در app.css):
  `[data-toast]`: `font-family var(--font-sans) · border-radius 16px · bg var(--color-paper) · color var(--color-ink) · border 1px var(--color-line) · box-shadow var(--sh-card) · position fixed bottom calc(92px + env(safe-area-inset-bottom)) center · font-size 14px`
- واریانت `.toast-green` (پیام‌های ویزارد/اعتبارسنجی): `bg var(--green-soft)` + بوردر `color-mix(in srgb, var(--color-green) 32%, transparent)` + آیکون سبز
- مدت‌ها: ۲۲۰۰ms (حذف از علاقه‌مندی) · ۲۶۰۰ms (پیام‌های خطا) · موفقیت‌ها ۲۶۰۰ms · حداکثر ۳ توست هم‌زمان

## ۲۶) قراردادهای عدد/فرمت — PHP منبع حقیقت
- ارقام فارسی: `FaDigits::plain` (لاتین→فارسی) · `toEn` معادل سمت JS برای ورودی · گروه‌بندی: `Intl.NumberFormat("fa-IR")` معادل PHP `number_format + FaDigits`
- قیمت: «{عدد کامل با صفرها} تومان/دلار» — در کارت compact و جزئیات کامل
- کارکرد: **«km عدد» — واحد قبل از عدد، بدون نقطه** · صفر → «صفر»
- زمان نسبی: لحظه‌ای/دقیقه/ساعت/دیروز/روز/هفته/ماه/سال پیش — **سمت سرور** رندر می‌شود (Blade helper؛ مشکل hydration ندارد)
- تاریخ آگهی (`listingDate`): امروز→«امروز · ساعت ۱۴:۰۳» · دیروز→«دیروز · ساعت …» · قدیمی‌تر→تاریخ شمسی `fa-IR-u-ca-persian` — همه با timezone `Asia/Tehran` (`TehranClock`)
- ورودی قیمت زنده (JS): `sepDigits` (گروه‌بندی حین تایپ) / `parseSep` / `tomanWords` («۳ میلیارد و ۲۵۰ میلیون و ۵۰۰ هزار تومان») در `design/format.js`
- لینک‌ها: `waLink(phone,text)` = `https://wa.me/…?text=…` · `tgLink(username)` = `https://t.me/…` (PHP)
- `.tnum` = `font-feature-settings:"tnum"` + `font-variant-numeric: tabular-nums` (همهٔ اعداد/قیمت/شمارنده‌ها)
- `.bdi` = `unicode-bidi: plaintext` (متن لاتین محافظت‌شده در RTL)
- اسکرول‌بارها: `.thin-scroll` (4px، thumb radius 999) · `.no-scrollbar` · `.snapx` (scroll-snap x mandatory + align start)
- `.img-badge` = `bg var(--scrim) + color #fff + backdrop-filter blur(6px)` · `.ink-footer` = فوتر جوهری `bg-brand color-onbrand radius 24px 24px 0 0`
- نرمال‌سازی جستجو `normFa`: ی/ي، ک/ك، حذف اعراب، نیم‌فاصله→فاصله، lowercase — **سرور** (همان نرمال‌ساز A §۰ که در S0 ساخته شد)؛ در JS فقط برای جستجوی داخل شیت برند/مدل

## ۲۷) واژگان محتوایی ثابت — در `lang/fa` (DoD #5)
| دسته | مقادیر (مرجع ← کلید lang ما) |
|---|---|
| گیربکس | اتوماتیک/دنده‌ای/CVT/DCT — `ads.gearbox.*` (enum E) |
| سوخت | بنزینی/دیزلی/هیبرید/پلاگین‌هیبرید/برقی/دوگانه‌سوز — `ads.fuel.*` |
| بدنه | سدان/شاسی‌بلند (SUV)/هاچ‌بک/کوپه/وانت/ون — `ads.body.*` |
| دسته‌های امکانات | امکانات رفاهی/فضای داخلی/ایمنی/چندرسانه‌ای/سایر — `ads.option_groups.*` |
| وضعیت بدنه | بدون رنگ/رنگ‌شدگی جزئی/صافکاری‌شده/تصادفی — `ads.body_condition.*` |
| سلامت فنی | سالم/سالم و پلمپ/سالم و بی‌خط و خش — `ads.health.*` |
| رنگ خودرو (سواچ) | سفید #F5F5F2 · سفید صدفی #EEEEE8 · مشکی #1A1A1A · نقره‌ای #B9BCC0 · خاکستری #7D8287 · تیتانیوم #5E6469 · آبی #1F4E8C · آبی تیره #12305B · قرمز #B3182A · نوک‌مدونی #8A5A2B — ثابت `CarColors` + `ads.color.*` |
| مرتب‌سازی | چیدمان مدیر/جدیدترین/ارزان‌ترین/گران‌ترین/کم‌کارکردترین — `public.sort.*` |
| وضعیت آگهی | draft/active/inactive → «پیش‌نویس/فعال/غیرفعال» — `ads.status.*` |

- سال میلادی خام همه‌جا (بدون +۶۲۱) · فیلتر کارکرد فقط «۴ نوع بدنهٔ اول»
- تُن بج وضعیت بدنه در آگهی: بدون رنگ/سالم/درحدصفر→ok · جزئی→warn · سایر→bad (helper `bodyConditionTone`)

## ۲۸) دسترس‌پذیری و معنائیت
- aria-label فارسی روی همهٔ آیکون‌باتن‌ها («بازگشت»، «تماس با ما»، «اشتراک‌گذاری»، «علاقه‌مندی»، «اکشن‌های مدیر»، «فیلتر پیشرفته»، «جستجو»، «باز کردن/نمایش کمتر»…) — مقدارها از `lang/fa/a11y.php`
- نقش‌ها: `role="checkbox/switch/tab/dialog/button"` روی اجزای سفارشی؛ وضعیت‌ها: `aria-pressed` (چیپ‌ها)، `aria-checked`، `aria-expanded` (آکاردئون)، `aria-selected` (Seg)، `aria-current="page|step"` (نوبار/ویزارد)
- کلیکِ کارت حاوی دکمه: `data-stop` + delegate (`e.stopPropagation()`) روی اکشن داخلی (قلب/اشتراک/منو)
- دکمهٔ لایت/دارک: دو آیکون با `hidden dark:block` / `block dark:hidden`
- فوکوس: همهٔ کنترل‌ها `outline-none` دارند اما `focus-visible:ring-2 ring-brand/40` سراسری در app.css (مرجع موبایل است؛ ما برای کیبورد اضافه می‌کنیم — انحراف آگاهانه)
- شیت‌ها: `role="dialog" aria-modal="true" aria-labelledby`؛ Esc بسته؛ فوکوس اولین کنترل و برگشت به بازکن

## ۲۹) اصول طراحی — قواعد تکرارشونده (عین مرجع + سه قاعدهٔ استک)
1. مونوکروم کامل؛ رنگ فقط سیگنال: سبز=انتخاب، قرمز=شمارنده/ندارد، آبی=احراز، pop=تجاری، رنگ نمایشگاه فقط در بج/فاب/باند پروفایل.
2. بدون سایهٔ واقعی — لبه با hairline (`shadow-card`=ring)؛ سایهٔ seg فقط برای عناصری که «بلند می‌شوند».
3. همهٔ لیست‌ها RTL با snap افقی؛ کاروسل‌ها `-mx-4 … px-4 scroll-px-4` برای خون‌گری با لبه.
4. ظرف واحد ۵۲۰px؛ همهٔ نوارهای ثابت هم عرض.
5. اعداد همیشه `tnum` و فارسی؛ واحد km قبل از عدد؛ قیمت کامل با صفرها.
6. فعال‌سازی سبز = «بوردر سبز + green-soft + متن مشکی» (متن هرگز سبز نمی‌شود جز شمارندهٔ ویزارد و آیکون‌ها).
7. قرص‌های مشکی (bg-ink/bg-brand) برای انتخاب چیپ؛ جوهری برای انتخاب برند.
8. ارتفاع کنترل‌ها: اینپوت/باتن بزرگ/ردیف انتخاب=۴۲px، چیپ‌ها=۳۲px، چیپ برند=۲۸px، سوییچ‌ها h-6 w-11 / h-7 w-12.
9. بازخورد لمسی haptic روی هر کنترل فعال (§۸) + `active:scale` بین 0.90–0.99.
10. تیتر صفحات ۱۷px bold در هدر h-[49px] (ویزارد/زیرصفحه‌ها h-12)؛ تیتر سکشن ۱۵px؛ تیتر داخل کارت ۱۳px.
11. hairline استاندارد: `border-line/60` (داخل کارت)، `border-line` (کنترل)، `border-line/50` (آکاردئون).
12. انیمیشن‌ها کوتاه (0.16–0.35) با `--ease-outx [0.22,1,0.36,1]`؛ معادل spring ها ثابت §۸.
13. **(استک)** هیچ متن فارسی در PHP/Blade — همه از `lang/fa`؛ کلاس‌های Tailwind و data-attributes مجازند.
14. **(استک)** state تجاری (فیلتر/مرتب‌سازی/بازهٔ آمار/حالت ارز) در **query string یا سشن** است، نه حافظهٔ کلاینت — لینک‌ها قابل اشتراک و کش‌پذیر.
15. **(استک)** JS فقط behavior است (haptic/شیت/توست/درگ/فرمت زنده) — همهٔ داده و متن از سرور می‌آید؛ بدون فریم‌ورک کلاینت.

## ۳۰) نقشهٔ فایل‌ها (بعد از پیاده‌سازی) + گام‌های اجرا
| فایل | محتوا |
|---|---|
| `resources/css/app.css` | فونت‌ها، `@custom-variant dark`، توکن‌های `@theme` لایت/دارک، رادیوس/سایه‌ها (`@utility shadow-card` و …)، کلاس‌های کمکی (tnum/bdi/skel/snapx/img-badge/ink-footer/thin-scroll/no-scrollbar)، تم toast، keyframe ها |
| `resources/views/layouts/app.blade.php` | html fa/rtl، viewport، themeColor، بار app.css، ظرف ۵۲۰، `<x-toast>`، theme.js |
| `resources/views/layouts/immersive.blade.php` | صفحات فرم/ویزارد بدون نوبار |
| `resources/views/x/…` | btn، chip، bdg، check، switch-row، pick-row، seg، car-img، input2، textarea2، section-title، car-card، price، spec-accordion، sheet، navbar، icon(s)، brand-mark، verified-badge، toast |
| `resources/js/design/*.js` | theme.js · haptic.js · toast.js · bsheet.js · seg.js · gallery.js · shrink.js · dnd.js · format.js (input زنده) |
| `app/Modules/Core/Support/ProfileBg.php` | پالت پروفایل + `badgeFill` |
| `lang/fa/{public,ads,panel,admin,a11y}.php` | واژگان §۲۷ + متن‌های UI |
| `public/fonts/` | IRANYekan FaNum (۶ فایل) + Vazirmatn-var.woff2 — باید vendor شود |

### گام‌های اجرا (تزریقی، هر گام مستقل و تست‌دار)
1. **زمینه:** app.css کامل (فونت vendor + توکن‌ها + کمکی‌ها) · لایه‌اوت app/immersive · theme.js/haptic.js — بدون تغییر ویوها (منفی به تست معماریِ «بدون فارسی در کد» نبخورد).
2. **اجزای پایه:** x/* اول: btn، chip، bdg، input2، seg، check — سپس navbar/هدرها.
3. **سایت عمومی:** home + کارت آگهی + جزئیات + گالری + فیلتر (شیت‌ها) — query-string based.
4. **پنل/نمایشگاه:** لیست آگهی، آمار (کارت‌ها/نمودار)، پروفایل نمایشگاه (پالت §۱۹).
5. **ویزارد ثبت آگهی:** صفحات پله‌ای + پراگرس + شیت‌های انتخاب + تصاویر (dnd).
6. **مدیر:** داشبورد، زیرصفحه‌ها، چیدمان درگ.
7. هر گام: سوئیت کامل سبز + Pint/PHPStan + commit مستقل (قاعدهٔ README).

> تاریخچهٔ تصمیم‌ها (R-ها) در سند مرجع باقی است؛ این سند فقط وسیلهٔ اجرا را به استک Laravel/Blade می‌بندد. هر انحرافِ عمدی از مرجع صریح علامت خورده است (فوکوس-رینگ کیبورد، زمان نسبی سرور-رندر، state در query/sشن، BrandMark فاز دوم، فونت‌های vendor-نشده).
