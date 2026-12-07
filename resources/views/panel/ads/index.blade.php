<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>آگهی‌های من — دیوار خودرو</title>
    <style>
        body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}
        main{max-width:920px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}
        .tabs{display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:1rem}
        .tabs a{background:#fff;border-radius:8px;padding:.45rem .9rem;font-size:.9rem;text-decoration:none;color:#1b1c1e}
        .tabs a.on{background:#0a5c9d;color:#fff}
        .card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:.8rem;display:flex;gap:1rem;align-items:center}
        .card img{width:110px;height:auto;border-radius:8px}
        .card .body{flex:1}
        .badge{display:inline-block;background:#e7f2ec;color:#0a7d43;border-radius:6px;padding:.15rem .55rem;font-size:.8rem;margin-inline-end:.4rem}
        .badge.warn{background:#fdecea;color:#b3261e}
        .badge.wait{background:#fff4e0;color:#9a6b00}
        .actions form,.actions a{display:inline-block;margin-inline-start:.4rem}
        button{border:0;border-radius:8px;padding:.4rem .9rem;font-family:inherit;cursor:pointer;background:#0a5c9d;color:#fff}
        button.danger{background:#b3261e}
        .row{background:#fff;border-radius:10px;padding:.7rem 1rem;margin-bottom:.5rem;font-size:.92rem;display:flex;flex-wrap:wrap;gap:.6rem;align-items:center}
        input[type=search],input[type=text]{border:1px solid #ccd2da;border-radius:8px;padding:.45rem .7rem;font-family:inherit;width:min(260px,100%)}
        .empty{background:#fff;border-radius:12px;padding:1.5rem;text-align:center;color:#5c6470}
    </style>
</head>
<body>
<main>
    <h1>آگهی‌های من</h1>
    <nav class="tabs">
        @foreach (['active' => 'فعال', 'pending' => 'در انتظار تأیید', 'rejected' => 'ردشده', 'draft' => 'پیش‌نویس', 'archive' => 'آرشیو'] as $key => $label)
            <a href="{{ route('panel.ads.index', ['tab' => $key]) }}"
               class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}
                ({{ \App\Modules\Core\Support\Numbers\FaDigits::plain(match ($key) {
                    'active' => $counts['active'],
                    'pending' => $counts['pending_review'],
                    'rejected' => $counts['rejected'],
                    'draft' => $counts['draft'],
                    'archive' => $counts['expired'] + $counts['sold'] + $counts['deleted'] + $counts['suspended'],
                }) }})</a>
        @endforeach
    </nav>
    <form method="get" style="margin-bottom:1rem">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="search" name="q" value="{{ $needle }}" placeholder="جستجو در عنوان">
        <button type="submit">جستجو</button>
    </form>

    @forelse ($ads as $ad)
        @php($first = $ad->images->first())
        @php($thumb = $first !== null ? \App\Modules\Ads\Support\ImageStorage::url((string) $first->path_thumb) : null)
        @if ($tab === 'archive')
            <div class="row" data-ad-row="{{ $ad->id }}">
                @if ($thumb !== null)<img src="{{ $thumb }}" alt="" style="width:56px;border-radius:6px">@endif
                <strong>{{ $ad->title }}</strong>
                <span class="badge {{ $ad->status === 'suspended' ? 'warn' : '' }}">
                    {{ ['expired' => 'منقضی', 'sold' => 'فروخته‌شده', 'deleted' => 'حذف‌شده', 'suspended' => 'تعلیق‌شده'][$ad->status] ?? $ad->status }}
                </span>
                @if ($ad->status === 'suspended' && $ad->reject_reason_public)
                    <span>{{ $ad->reject_reason_public }} — با پشتیبانی تماس بگیرید</span>
                @endif
                @if ($ad->status === 'expired')
                    <form method="post" action="{{ route('panel.ads.renew', $ad->id) }}">@csrf
                        <button type="submit">تمدید</button></form>
                @endif
                <form method="post" action="{{ route('panel.ads.duplicate', $ad->id) }}">@csrf
                    <button type="submit">ثبت آگهی مشابه</button></form>
            </div>
        @elseif ($ad->status === 'pending_review')
            <div class="card" data-ad-row="{{ $ad->id }}">
                @if ($thumb !== null)<img src="{{ $thumb }}" alt="{{ $ad->title }}">@endif
                <div class="body">
                    <strong>{{ $ad->title }}</strong>
                    <p><span class="badge wait">در انتظار تأیید</span>
                        ارسال: {{ $ad->submitted_at?->setTimezone('Asia/Tehran')->format('Y-m-d H:i') }}</p>
                    <p style="color:#5c6470;font-size:.88rem">این آگهی تا پایان بررسی قابل تغییر نیست.</p>
                </div>
                <div class="actions">
                    <form method="post" action="{{ route('panel.ads.destroy', $ad->id) }}">@csrf
                        <button type="submit" class="danger">حذف</button></form>
                </div>
            </div>
        @elseif ($ad->status === 'rejected')
            <div class="card" data-ad-row="{{ $ad->id }}">
                @if ($thumb !== null)<img src="{{ $thumb }}" alt="{{ $ad->title }}">@endif
                <div class="body">
                    <strong>{{ $ad->title }}</strong>
                    <p><span class="badge warn">ردشده</span> {{ $ad->reject_reason_public }}</p>
                </div>
                <div class="actions">
                    <a href="{{ route('panel.ads.edit', $ad->id) }}">ویرایش و ارسال مجدد</a>
                </div>
            </div>
        @elseif ($ad->status === 'draft')
            <div class="card" data-ad-row="{{ $ad->id }}">
                @if ($thumb !== null)<img src="{{ $thumb }}" alt="{{ $ad->title }}">@endif
                <div class="body"><strong>{{ $ad->title }}</strong><p>پیش‌نویس</p></div>
                <div class="actions">
                    <a href="{{ route('panel.ads.edit', $ad->id) }}">ادامه ثبت</a>
                    <form method="post" action="{{ route('panel.ads.destroy', $ad->id) }}">@csrf
                        <button type="submit" class="danger">حذف</button></form>
                </div>
            </div>
        @else
            <div class="card" data-ad-row="{{ $ad->id }}">
                @if ($thumb !== null)<img src="{{ $thumb }}" alt="{{ $ad->title }}">@endif
                <div class="body">
                    <strong>{{ $ad->title }}</strong>
                    <p>
                        <span class="badge">فعال</span>
                        {{ $cityNames->get($ad->city_id) }} — سال {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $ad->year) }}
                        @if ($ad->expires_at !== null)
                            — {{ \App\Modules\Core\Support\Numbers\FaDigits::plain(max(0, (int) now()->diffInDays($ad->expires_at))) }} روز باقی‌مانده
                        @endif
                    </p>
                    <p style="color:#0a7d43;font-weight:700">
                        {{ $ad->price_type === 'fixed' ? number_format((float) $ad->price).' تومان' : ($ad->price_type === 'negotiable' ? 'توافقی' : 'تماس بگیرید') }}
                    </p>
                    <p style="color:#5c6470;font-size:.85rem">آمار نمایش/بازدید/شماره پس از راه‌اندازی ماژول آمار نمایش داده می‌شود.</p>
                </div>
                <div class="actions">
                    <a href="{{ url('/ads/'.$ad->id.'-'.(string) $ad->slug) }}">مشاهده</a>
                    <a href="{{ route('panel.ads.edit', $ad->id) }}">ویرایش</a>
                    <form method="post" action="{{ route('panel.ads.bump', $ad->id) }}">@csrf
                        <button type="submit">نردبان</button></form>
                    <form method="post" action="{{ route('panel.ads.mark_sold', $ad->id) }}">@csrf
                        <button type="submit">فروخته شد</button></form>
                    <form method="post" action="{{ route('panel.ads.destroy', $ad->id) }}">@csrf
                        <button type="submit" class="danger">حذف</button></form>
                </div>
            </div>
        @endif
    @empty
        <div class="empty">آگهی‌ای در این تب نیست.</div>
    @endforelse

    <div style="margin-top:1.2rem">{{ $ads->links() }}</div>
</main>
</body>
</html>
