<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>آمار آگهی — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:860px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.8rem}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);text-align:center}.card strong{display:block;font-size:1.6rem;color:#0a5c9d}h1{font-size:1.3rem}.tabs a{display:inline-block;background:#fff;border-radius:8px;padding:.4rem .9rem;margin-inline-end:.5rem;text-decoration:none;color:#42464c}.tabs a.on{background:#0a5c9d;color:#fff}.chart{background:#fff;border-radius:12px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-top:1rem}.chart .bars{display:flex;align-items:flex-end;gap:3px;height:120px;direction:ltr}.chart .bars div{flex:1;background:#0a5c9d;border-radius:2px 2px 0 0;min-height:2px}.note{color:#5c6470;font-size:.85rem;margin-top:.8rem}</style>
</head>
<body>
<main>
    <h1>آمار آگهی: {{ $ad->title }}</h1>
    <p class="tabs">
        <a class="{{ $period === 7 ? 'on' : '' }}" href="?period=7">۷ روز اخیر</a>
        <a class="{{ $period === 30 ? 'on' : '' }}" href="?period=30">۳۰ روز اخیر</a>
    </p>
    <div class="cards">
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $totals['impressions']) }}</strong>نمایش در نتایج</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $totals['views']) }}</strong>بازدید آگهی</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $totals['phone_reveals']) }}</strong>مشاهده شماره</div>
        <div class="card"><strong>{{ $ctr === null ? '—' : \App\Modules\Core\Support\Numbers\FaDigits::plain((string) $ctr) }}</strong>نرخ کلیک</div>
        <div class="card"><strong>{{ $callRate === null ? '—' : \App\Modules\Core\Support\Numbers\FaDigits::plain((string) $callRate) }}</strong>نرخ تماس</div>
    </div>
    <div class="chart">
        <div class="bars">
            @foreach ($series as $day)
                @php($h = max(2, (int) round(($day['views'] / max(1, max(array_column($series, 'views'))) * 118))))
                <div style="height:{{ $h }}px" title="{{ $day['date'] }} — {{ $day['views'] }} بازدید"></div>
            @endforeach
        </div>
        <p class="note">سری نخست: بازدید روزانه — {{ \App\Modules\Core\Support\TehranClock::toJalali(now('Asia/Tehran')->subDays($period - 1)) }} تا {{ \App\Modules\Core\Support\TehranClock::toJalali(now('Asia/Tehran')) }}</p>
    </div>
    <p class="note">آمار تقریبی است.
        @if ($lastUpdate !== null)
            به‌روزرسانی: {{ $lastUpdate }}
        @endif
    </p>
    <p><a href="{{ url(auth()->user()->type === 'personal' ? '/panel/ads' : '/showroom/ads') }}">بازگشت به آگهی‌های من</a></p>
</main>
</body>
</html>
