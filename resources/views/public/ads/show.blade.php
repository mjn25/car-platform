<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $ad['title'] }} — دیوار خودرو</title>
    <link rel="canonical" href="{{ url('/ads/'.$ad['id'].'-'.(string) $ad['slug']) }}">
    <meta name="description" content="{{ mb_substr((string) $ad['description'], 0, 150) }}">
    <style>
        body { font-family: Tahoma, 'Vazirmatn', sans-serif; margin: 0; background: #f6f7f9; color: #1b1c1e; }
        main { max-width: 960px; margin: 0 auto; padding: clamp(1rem, 3vw, 2rem); }
        .card { background: #fff; border-radius: 12px; padding: clamp(1rem, 3vw, 1.75rem); box-shadow: 0 1px 4px rgba(0,0,0,.06); margin-bottom: 1rem; }
        .gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: .75rem; }
        .gallery img { width: 100%; height: auto; border-radius: 8px; }
        .price { font-size: 1.35rem; font-weight: 700; color: #0a7d43; }
        .specs { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .75rem; margin-top: 1rem; }
        .specs div { background: #f2f4f7; border-radius: 8px; padding: .6rem .8rem; font-size: .9rem; }
        .badge { display: inline-block; background: #e7f2ec; color: #0a7d43; border-radius: 6px; padding: .2rem .55rem; font-size: .8rem; }
        h1 { font-size: clamp(1.2rem, 4vw, 1.7rem); margin: .4rem 0; }
        dl, p { line-height: 1.9; }
        a { color: #0a5c9d; }
    </style>
    @php($jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $ad['title'],
        'description' => mb_substr((string) $ad['description'], 0, 300),
        'image' => collect($ad['images'])->pluck('medium')->all(),
        'brand' => ['@type' => 'Brand', 'name' => $ad['brand']],
        'offers' => ['@type' => 'Offer', 'price' => $ad['price'], 'priceCurrency' => 'IRR'],
    ])
    <script type="application/ld+json">@json($jsonLd)</script>
</head>
<body>
<main>
    <h1>{{ $ad['title'] }}</h1>
    <p>
        <span class="badge">{{ $ad['brand'] }} {{ $ad['model'] }}</span>
        <span class="badge">سال {{ $ad['year'] }}</span>
        <span class="badge">{{ $ad['city'] }}</span>
        <span class="badge">{{ $ad['seller']['type'] === 'dealer' ? 'نمایشگاه' : 'شخصی' }}</span>
        @if ($ad['seller']['is_verified'])
            <span class="badge">تأیید‌شده</span>
        @endif
    </p>
    <div class="card">
        @if (count($ad['images']) > 0)
            <div class="gallery">
                @foreach ($ad['images'] as $image)
                    <img src="{{ $image['medium'] }}" alt="{{ $ad['title'] }}" loading="lazy">
                @endforeach
            </div>
        @endif
        <p class="price">
            @if ($ad['price_type'] === 'fixed')
                {{ number_format((float) $ad['price']) }} تومان
            @elseif ($ad['price_type'] === 'negotiable')
                توافقی
            @else
                تماس بگیرید
            @endif
        </p>
        @if ($ad['sale_type'] === 'installment')
            <p>پیش‌پرداخت: {{ number_format((float) $ad['down_payment']) }} تومان —
                {{ $ad['installment_count'] }} قسط {{ number_format((float) $ad['installment_amount']) }} تومانی</p>
        @endif
        <div class="specs">
            <div>کارکرد: {{ number_format((float) $ad['mileage']) }} کیلومتر</div>
            <div>وضعیت بدنه: {{ ['unpainted' => 'بدون رنگ', 'painted' => 'رنگ‌شدگی'][$ad['body_condition']] ?? $ad['body_condition'] }}</div>
            <div>سوخت: {{ ['petrol' => 'بنزینی', 'gas' => 'دوگانه‌سوز', 'hybrid' => 'هیبریدی'][$ad['fuel_type']] ?? $ad['fuel_type'] }}</div>
            <div>گیربکس: {{ ['manual' => 'دستی', 'automatic' => 'اتوماتیک'][$ad['gearbox']] ?? $ad['gearbox'] }}</div>
        </div>
    </div>
    <div class="card">
        <h2>توضیحات</h2>
        <p>{{ $ad['description'] }}</p>
        <p>فروشنده: {{ $ad['seller']['display_name'] }} — شماره تماس پس از کلیک روی «مشاهده شماره» نمایش داده می‌شود.</p>
        <p><button id="phone-btn" type="button">{{ __('stats.show_phone') }}</button> <strong id="phone-out"></strong></p>
        <p>انتشار: {{ $ad['first_published_at'] ? \Illuminate\Support\Carbon::parse($ad['first_published_at'])->setTimezone('Asia/Tehran')->format('Y-m-d') : '—' }}</p>
    </div>
    <p><a href="{{ url('/ads') }}">بازگشت به فهرست آگهی‌ها</a></p>
</main>
{{-- N §5.1/§6.2: the view beacon + the phone reveal (the number lives ONLY behind this endpoint) --}}
<meta name="csrf-token" content="{{ csrf_token() }}">
<script>
window.addEventListener('load', function () {
    fetch('{{ url('/e') }}', {
        method: 'POST',
        keepalive: true,
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({t: 'view', ids: [{{ (int) $ad['id'] }}]})
    });
    var btn = document.getElementById('phone-btn');
    if (btn) {
        btn.addEventListener('click', function () {
            fetch('{{ url('/ads/'.$ad['id'].'/phone') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            }).then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
              .then(function (data) {
                  document.getElementById('phone-out').textContent = data.phone;
              })
              .catch(function (s) {
                  document.getElementById('phone-out').textContent = s === 429
                      ? {{ Js::from(__('stats.phone_limited')) }}
                      : {{ Js::from(__('stats.phone_unavailable')) }};
              });
        });
    }
});
</script>
</body>
</html>
