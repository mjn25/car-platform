<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>طرح‌ها و اشتراک — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:860px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:.8rem}.tag{display:inline-block;border-radius:6px;padding:.15rem .6rem;font-size:.85rem;background:#e7f2ec;color:#0a7d43}.soon{background:#eceff3;color:#5c6470}h1{font-size:1.3rem}</style>
</head>
<body>
<main>
    <h1>طرح‌ها و اشتراک</h1>
    <div class="card">
        <p><strong>showroom_trial</strong> — طرح آزمایشی نمایشگاه <span class="tag">فعال</span></p>
        <p>سقف آگهی فعال: {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) \App\Modules\Core\Support\Settings\Settings::get('showroom.trial_max_active')) }} — اعتبار بالابر پس از راه‌اندازی پرداخت.</p>
    </div>
    <div class="card">
        <p><strong>طرح پایه</strong> <span class="tag soon">به‌زودی</span></p>
        <p><strong>طرح حرفه‌ای</strong> <span class="tag soon">به‌زودی</span></p>
        @if (! $paymentsEnabled)
            <p style="color:#5c6470">فعال‌سازی طرح‌های دیگر پس از راه‌اندازی درگاه، از همین صفحه انجام می‌شود.</p>
        @endif
    </div>
</main>
</body>
</html>
