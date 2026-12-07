<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ارتقای آگهی — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:860px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:.8rem}.tag{display:inline-block;border-radius:6px;padding:.15rem .6rem;font-size:.85rem;background:#e7f2ec;color:#0a7d43}.soon{background:#eceff3;color:#5c6470}h1{font-size:1.3rem}ul{margin:.4rem 0;padding-inline-start:1.2rem;color:#42464c}button{background:#0a7d43;color:#fff;border:0;border-radius:8px;padding:.5rem 1.2rem;font-family:inherit;font-size:1rem;cursor:pointer}button:disabled{background:#9aa2ab;cursor:not-allowed}.flash{background:#fbeaea;color:#a33;border-radius:8px;padding:.6rem 1rem;margin-bottom:.8rem}</style>
</head>
<body>
<main>
    <h1>ارتقای آگهی: {{ $ad->title }}</h1>
    @if (session('error'))
        <div class="flash">{{ session('error') }}</div>
    @endif
    @foreach ($packs as $pack)
        <div class="card">
            <p><strong>{{ $pack->name_fa }}</strong>
                @if (! $paymentsEnabled)
                    <span class="tag soon">به‌زودی</span>
                @endif
            </p>
            <ul>
                <li>مدت نمایش: {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) ($pack->features['days']['days'] ?? 30)) }} روز</li>
                @if (isset($pack->features['auto_bump_per_day']))
                    <li>بالابر خودکار روزانه</li>
                @endif
                @if (isset($pack->features['green_badge']))
                    <li>برچسب سبز «آگهی ویژه»</li>
                @endif
                @if (isset($pack->features['related']))
                    <li>نمایش در آگهی‌های مرتبط</li>
                @endif
                @if (isset($pack->features['pin_hours']))
                    <li>سنجاق {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $pack->features['pin_hours']['hours']) }} ساعته</li>
                @endif
                @if (isset($pack->features['sms_notify_count']))
                    <li>اطلاع‌رسانی به خریداران (پس از راه‌اندازی)</li>
                @endif
            </ul>
            <p><strong>قیمت این آگهی: {{ is_int($pack->price) ? \App\Modules\Core\Support\Numbers\FaDigits::plain(number_format($pack->price)).' تومان' : 'تعیین نشده' }}</strong></p>
            <form method="post" action="{{ route('panel.ads.upgrade.store', $ad->id) }}">
                @csrf
                <input type="hidden" name="plan" value="{{ $pack->code }}">
                <input type="hidden" name="idempotency_key" value="up-{{ $ad->id }}-{{ $pack->code }}-{{ auth()->id() }}-{{ now()->utc()->format('Ymd') }}">
                <button type="submit" {{ $paymentsEnabled ? '' : 'disabled' }}>{{ $paymentsEnabled ? 'ادامه و پرداخت' : 'پرداخت هنوز فعال نیست' }}</button>
            </form>
        </div>
    @endforeach
</main>
</body>
</html>
