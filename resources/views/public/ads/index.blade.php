<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>فهرست آگهی‌های خودرو — دیوار خودرو</title>
    <style>
        body { font-family: Tahoma, 'Vazirmatn', sans-serif; margin: 0; background: #f6f7f9; color: #1b1c1e; }
        main { max-width: 960px; margin: 0 auto; padding: clamp(1rem, 3vw, 2rem); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem; }
        .card { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .card img { width: 100%; height: auto; display: block; }
        .card .body { padding: .8rem 1rem; }
        .card .price { color: #0a7d43; font-weight: 700; }
        .card .meta { color: #5c6470; font-size: .85rem; margin-top: .3rem; }
        .filters { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
        .filters a { background: #fff; border-radius: 8px; padding: .4rem .8rem; font-size: .85rem; text-decoration: none; color: #0a5c9d; }
        h1 { font-size: clamp(1.2rem, 4vw, 1.6rem); }
    </style>
</head>
<body>
<main>
    <h1>آگهی‌های خودرو</h1>
    <nav class="filters">
        <a href="{{ url('/ads') }}">همه</a>
        <a href="{{ url('/ads?brand=peugeot') }}">پژو</a>
        <a href="{{ url('/ads?city=tehran') }}">تهران</a>
        <a href="{{ url('/ads?condition=zero') }}">صفر</a>
        <a href="{{ url('/ads?price_max=500000000') }}">تا ۵۰۰ میلیون</a>
    </nav>
    <div class="grid">
        @forelse ($ads as $ad)
            @php($first = $ad->images->first())
            <a class="card" href="{{ url('/ads/'.$ad->id.'-'.(string) $ad->slug) }}">
                @if ($first !== null)
                    <img src="{{ \App\Modules\Ads\Support\ImageStorage::url((string) $first->path_thumb) }}" alt="{{ $ad->title }}" loading="lazy">
                @endif
                <div class="body">
                    <div>{{ $ad->title }}</div>
                    <div class="price">
                        {{ $ad->price_type === 'fixed' ? number_format((float) $ad->price).' تومان' : ($ad->price_type === 'negotiable' ? 'توافقی' : 'تماس بگیرید') }}
                    </div>
                    <div class="meta">{{ $cityNames->get($ad->city_id) }} — سال {{ $ad->year }}</div>
                </div>
            </a>
        @empty
            <p>فعلاً آگهی‌ای با این فیلترها نیست.</p>
        @endforelse
    </div>
    <div style="margin-top:1.5rem">{{ $ads->links() }}</div>
</main>
{{-- N §5.1: the impressions beacon — one request per page load, after load --}}
<script>
window.addEventListener('load', function () {
    var ids = {{ collect($ads->getCollection()->pluck('id'))->take(30)->values()->toJson() }};
    if (ids.length === 0) return;
    fetch('{{ url('/e') }}', {
        method: 'POST',
        keepalive: true,
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({t: 'imp', ids: ids})
    });
});
</script>
</body>
</html>
