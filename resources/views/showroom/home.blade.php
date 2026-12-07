<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>داشبورد نمایشگاه — دیوار خودرو</title>
    <style>
        body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}
        main{max-width:960px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem;margin-bottom:1rem}
        .card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06)}
        .card h2{font-size:1rem;margin:.2rem 0}
        .big{font-size:1.6rem;font-weight:700;color:#0a5c9d}
        .bar{background:#e7ecf3;border-radius:8px;height:12px;overflow:hidden;margin-top:.5rem}
        .bar span{display:block;height:100%;background:#0a7d43}
        nav a{display:inline-block;margin-inline-end:.9rem;color:#0a5c9d;text-decoration:none}
        .warn{background:#fff4e0;border-radius:10px;padding:.7rem 1rem;margin-bottom:1rem;color:#9a6b00}
        h1{font-size:1.35rem}
    </style>
</head>
<body>
<main>
    <h1>داشبورد نمایشگاه</h1>
    @if ($expiringSoon > 0)
        <div class="warn">{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($expiringSoon) }} آگهی تا {{ \App\Modules\Core\Support\Numbers\FaDigits::plain($warningDays) }} روز آینده منقضی می‌شود — از صفحهٔ آگهی‌ها تمدید کنید.</div>
    @endif
    <div class="grid">
        <div class="card">
            <h2>آگهی فعال</h2>
            <p class="big">{{ \App\Modules\Core\Support\Numbers\FaDigits::format($active) }} از {{ \App\Modules\Core\Support\Numbers\FaDigits::format($ceiling) }}</p>
            <div class="bar"><span style="width:{{ min(100, (int) ($active * 100 / max(1, $ceiling))) }}%"></span></div>
        </div>
        <div class="card">
            <h2>ثبت امروز</h2>
            <p class="big">{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($submittedToday) }}</p>
        </div>
        <div class="card">
            <h2>در انتظار تأیید</h2>
            <p class="big">{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($pending) }}</p>
        </div>
        <div class="card">
            <h2>ردشده</h2>
            <p class="big">{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($rejected) }}</p>
        </div>
    </div>
    <div class="card">
        <nav>
            <a href="{{ route('showroom.ads.index') }}">آگهی‌ها (جدول)</a>
            <a href="{{ route('showroom.ads.create') }}">ثبت آگهی</a>
            <a href="{{ route('showroom.plans') }}">طرح‌ها</a>
            <a href="{{ route('showroom.messages') }}">پیام‌ها @if ($unreadMessages > 0)({{ \App\Modules\Core\Support\Numbers\FaDigits::plain($unreadMessages) }})@endif</a>
            <a href="{{ route('showroom.profile') }}">پروفایل نمایشگاه</a>
        </nav>
        <p style="color:#5c6470;font-size:.88rem">آمار کل و ۵ آگهی برتر پس از راه‌اندازی ماژول آمار نمایش داده می‌شود.</p>
    </div>
</main>
</body>
</html>
