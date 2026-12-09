# فونت‌های self-host (دیزاین سیستم §۱)

| فایل | وضعیت | منبع |
|---|---|---|
| `Vazirmatn-var.woff2` | ✅ vendor شده (متغیر ۱۰۰–۹۰۰) | پکیج npm `vazirmatn` — مجوز `Vazirmatn-OFL.txt` (SIL OFL 1.1) |
| `iranyekanweblightfanum.woff` | ⬜ باید اضافه شود | IRANYekan فونت تجاری است — از نسخهٔ دارای مجوز مالک پروژه (همان فایل‌های اپ مرجع) کپی شود |
| `iranyekanwebregularfanum.woff` | ⬜ | همین‌طور |
| `iranyekanwebmediumfanum.woff` | ⬜ | همین‌طور |
| `iranyekanwebboldfanum.woff` | ⬜ | همین‌طور |
| `iranyekanwebextraboldfanum.woff` | ⬜ | همین‌طور |
| `iranyekanwebextrablackfanum.woff` | ⬜ | همین‌طور |

تا پیش از اضافه‌شدن فایل‌های IRANYekan، قواعد `@font-face` آن‌ها بی‌اثرند و
**Vazirmatn** به‌عنوان فونت اصلی نمایش داده می‌شود (توکن `--font-sans` ترتیب
fallback را رعایت می‌کند). هیچ تغییری در CSS لازم نیست؛ فقط فایل‌ها را در همین
پوشه بگذارید.
