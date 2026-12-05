# تصویرهای آزمون (S5 — US-E-03/04/24)

همه‌ی فایل‌ها ساخته‌شده و مصنوعی‌اند؛ هیچ عکس واقعی و هیچ موقعیت مکانی واقعی در آن‌ها نیست.
سازنده: `/home/z/my-project/scripts/make-image-fixtures.php` (بیرون از مخزن). اگر فایلی تغییر کرد،
همه را دوباره با همان اسکریپت بسازید (مثلاً پس از تغییر `tests/Support/ImageFixtures.php`).

| فایل | حجم (بایت) | finfo | getimagesize | کاربرد |
| --- | --- | --- | --- | --- |
| `car-640x480.jpg` | 14046 | image/jpeg | 640×480 | ورودی سالم JPEG |
| `car-640x480.png` | 3155 | image/png | 640×480 | ورودی سالم PNG |
| `car-640x480.webp` | 3264 | image/webp | 640×480 | ورودی سالم WebP |
| `small-300x200.png` | 1387 | image/png | 300×200 | زیر حداقل ابعاد (E-T30) |
| `exif-orientation6-gps.jpg` | 14218 | image/jpeg | 640×480 | Orientation=6 + GPS ساختگی (E-T28، SEC-T44) |
| `fake-8000x8000.jpg` | 326 | image/jpeg | 8000×8000 | سرآیند دروغین بدون تصویر (SEC-T43) |
| `corrupt.jpg` | 320 | image/jpeg | false | بایت‌های JPEG بدون فریم (E-T27) |
| `shell-as-jpg.jpg` | 37 | text/x-php | false | PHP با نام `.jpg` (E-T27) |
| `polyglot.jpg` | 14070 | image/jpeg | 640×480 | JPEG سالم + PHP بعد از EOI (SEC-T40) |
| `evil.svg` | 140 | image/svg+xml | — | محتوای فعال (SEC-T41) |
| `evil.html` | 67 | text/html | — | محتوای فعال (SEC-T41) |
| `evil.phtml` | 23 | text/x-php | — | محتوای فعال (SEC-T41) |

ورودی‌هایی که به مرز اندازه/پیکسل وابسته‌اند فایل نیستند و در زمان اجرا ساخته می‌شوند
(`tests/Support/ImageFixtures.php`): `flatJpeg`، `undecodableJpeg` (JPEG دوازده‌بیتی)،
`paddedJpeg` (دقیقاً N بایت) و `wideJpeg`.
