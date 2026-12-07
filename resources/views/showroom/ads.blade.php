<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>آگهی‌های نمایشگاه — دیوار خودرو</title>
    <style>
        body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}
        main{max-width:1080px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}
        .table-wrap{overflow-x:auto}
        table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06);font-size:.9rem}
        th,td{padding:.6rem .7rem;text-align:right;border-bottom:1px solid #eef1f5;white-space:nowrap}
        th{background:#f2f4f7}
        .tabs a{display:inline-block;background:#fff;border-radius:8px;padding:.45rem .9rem;margin-inline-end:.4rem;font-size:.9rem;text-decoration:none;color:#1b1c1e}
        .tabs a.on{background:#0a5c9d;color:#fff}
        .badge{display:inline-block;background:#e7f2ec;color:#0a7d43;border-radius:6px;padding:.1rem .5rem;font-size:.8rem}
        button{border:0;border-radius:8px;padding:.4rem .9rem;font-family:inherit;cursor:pointer;background:#0a5c9d;color:#fff}
        button.danger{background:#b3261e}
        input,select{border:1px solid #ccd2da;border-radius:8px;padding:.4rem .6rem;font-family:inherit}
        .summary{background:#fff;border-radius:10px;padding:.7rem 1rem;margin-bottom:.8rem;font-size:.9rem}
        img{width:56px;height:auto;border-radius:6px}
    </style>
</head>
<body>
<main>
    <h1>مدیریت آگهی‌ها</h1>
    <nav class="tabs">
        <a href="{{ route('showroom.ads.index') }}" class="{{ $tab === 'current' ? 'on' : '' }}">جاری</a>
        <a href="{{ route('showroom.ads.index', ['tab' => 'archive']) }}" class="{{ $tab === 'archive' ? 'on' : '' }}>آرشیو (فقط فهرست)</a>
    </nav>
    <form method="get" style="margin-bottom:.8rem">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="search" name="q" value="{{ $needle }}" placeholder="جستجوی عنوان">
        <select name="status">
            <option value="">همهٔ وضعیت‌ها</option>
            @foreach (['active' => 'فعال', 'pending_review' => 'در انتظار تأیید', 'rejected' => 'ردشده', 'draft' => 'پیش‌نویس', 'expired' => 'منقضی', 'sold' => 'فروخته‌شده', 'deleted' => 'حذف‌شده', 'suspended' => 'تعلیق‌شده'] as $key => $label)
                <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit">اعمال</button>
        <a href="{{ route('showroom.ads.create') }}" style="margin-inline-start:1rem">+ ثبت آگهی</a>
    </form>

    @if (is_array($summary) || $summary instanceof \Illuminate\Contracts\Support\Arrayable)
        <div class="summary">
            <strong>خلاصه عملیات گروهی:</strong> {{ \App\Modules\Core\Support\Numbers\FaDigits::plain($summary['ok'] ?? 0) }} موفق،
            {{ \App\Modules\Core\Support\Numbers\FaDigits::plain($summary['fail'] ?? 0) }} ناموفق.
            @foreach (($summary['results'] ?? []) as $r)
                <span style="display:inline-block;margin-inline-start:.5rem;color:{{ $r['ok'] ? '#0a7d43' : '#b3261e' }}">
                    #{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($r['id']) }}: {{ $r['message'] }}</span>
            @endforeach
        </div>
    @endif

    <form method="post" action="{{ route('showroom.ads.bulk', ['action' => 'mark-sold']) }}" id="bulk-form">
        @csrf
        <div style="margin-bottom:.6rem;display:flex;gap:.5rem;flex-wrap:wrap">
            <button type="submit">علامت «فروخته شد»</button>
            <button type="submit" formaction="{{ route('showroom.ads.bulk', ['action' => 'bump']) }}">نردبان گروهی</button>
            <button type="submit" formaction="{{ route('showroom.ads.bulk', ['action' => 'renew']) }}">تمدید گروهی</button>
            <button type="submit" formaction="{{ route('showroom.ads.bulk', ['action' => 'delete']) }}" class="danger">حذف گروهی</button>
            <input type="text" name="confirm" placeholder="تایپ کنید: حذف">
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th></th><th>تصویر</th><th>عنوان</th><th>سال</th><th>قیمت</th><th>وضعیت</th><th>شهر</th><th>آمار</th><th>عملیات</th></tr></thead>
                <tbody>
                @forelse ($ads as $ad)
                    @php($first = $ad->images->first())
                    <tr data-ad-row="{{ $ad->id }}">
                        <td><input type="checkbox" name="ids[]" value="{{ $ad->id }}"></td>
                        <td>@if ($first !== null)<img src="{{ \App\Modules\Ads\Support\ImageStorage::url((string) $first->path_thumb) }}" alt="">@endif</td>
                        <td>{{ $ad->title }}</td>
                        <td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $ad->year) }}</td>
                        <td>{{ $ad->price_type === 'fixed' ? number_format((float) $ad->price) : ($ad->price_type === 'negotiable' ? 'توافقی' : 'تماس') }}</td>
                        <td><span class="badge">{{ ['active' => 'فعال', 'pending_review' => 'در انتظار', 'rejected' => 'ردشده', 'draft' => 'پیش‌نویس', 'expired' => 'منقضی', 'sold' => 'فروخته‌شده', 'deleted' => 'حذف‌شده', 'suspended' => 'تعلیق‌شده'][$ad->status] ?? $ad->status }}</span>
                            @if ($ad->status === 'suspended' && $ad->reject_reason_public)<br>{{ $ad->reject_reason_public }}@endif</td>
                        <td>{{ $cityNames->get($ad->city_id) }}</td>
                        <td style="color:#5c6470">پس از ماژول آمار</td>
                        <td>
                            @if ($ad->status === 'active' || $ad->status === 'draft' || $ad->status === 'rejected')
                                <a href="{{ route('panel.ads.edit', $ad->id) }}">ویرایش</a>
                            @endif
                            <form method="post" action="{{ route('panel.ads.duplicate', $ad->id) }}" style="display:inline">@csrf
                                <button type="submit" style="background:#5c6470">مشابه</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:#5c6470">آگهی‌ای نیست.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </form>
    <p style="color:#5c6470;font-size:.85rem">ویرایش محتوای گروهی و ارتقای پولی گروهی مجاز نیست — هر آگهی جداگانه بررسی می‌شود.</p>
    <div style="margin-top:1rem">{{ $ads->links() }}</div>
</main>
</body>
</html>
