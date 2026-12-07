<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.ads.title') }} #{{ $ad->id }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.ads.title') }} #{{ $ad->id }} — {{ __('admin.ads.status_'.$ad->status) }}</h1>
        <p><a href="{{ route('admin.ads') }}">{{ __('admin.ads.list_title') }}</a></p>

        @if (session('status'))<p>{{ session('status') }}</p>@endif
        @if (session('error'))<p>{{ session('error') }}</p>@endif

        <table>
            <tr><th>{{ __('admin.ads.column_title') }}</th><td>{{ $ad->title ?? '—' }}</td></tr>
            <tr><th>شناسه کاربر</th><td>{{ $ad->user_id }}</td></tr>
            <tr><th>{{ __('admin.ads.column_price') }}</th><td>{{ $ad->price ?? '—' }}</td></tr>
            <tr><th>برند/مدل</th><td>{{ $ad->brand_id }} / {{ $ad->model_id }}</td></tr>
            <tr><th>سال</th><td>{{ $ad->year }}</td></tr>
            <tr><th>کارکرد</th><td>{{ $ad->mileage }}</td></tr>
            <tr><th>{{ __('admin.ads.private_phone') }}</th><td>{{ $ad->contact_phone }}</td></tr>
            <tr><th>{{ __('admin.ads.admin_note') }}</th><td>{{ $ad->admin_note ?? '—' }}</td></tr>
            <tr><th>توضیحات</th><td>{{ $ad->description }}</td></tr>
        </table>

        <p>
            @if ($canEdit)
                <a href="{{ route('admin.ads.edit', $ad->id) }}">{{ __('admin.ads.action_edit') }}</a>
            @endif
        </p>

        @if ($canSuspend && $ad->status === \App\Modules\Ads\Models\Ad::STATUS_ACTIVE)
            <form method="POST" action="{{ route('admin.ads.suspend', $ad->id) }}">
                @csrf
                <label>{{ __('admin.ads.reason_public_label') }}<input name="reason_public" required></label>
                <label>{{ __('admin.ads.reason_internal_label') }}<input name="reason"></label>
                <button type="submit">{{ __('admin.ads.action_suspend') }}</button>
            </form>
        @endif

        <h2>{{ __('admin.ads.history_title') }}</h2>
        <ul>
            @foreach ($history as $row)
                <li>{{ $row->from_status ?? '—' }} → {{ $row->to_status }} ({{ $row->actor_type }})</li>
            @endforeach
        </ul>

        @if (isset($stats))
            {{-- N §7 (N-T26): the read-only stats block for ads.view holders --}}
            <h2>{{ __('stats.admin_title') }}</h2>
            <table>
                <tr><th>نمایش در نتایج</th><td>{{ $stats['impressions'] }}</td></tr>
                <tr><th>بازدید آگهی</th><td>{{ $stats['views'] }}</td></tr>
                <tr><th>مشاهده شماره</th><td>{{ $stats['phone_reveals'] }}</td></tr>
            </table>
        @endif
    </main>
</body>
</html>
