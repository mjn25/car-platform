<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.ads.review_title') }} #{{ $ad->id }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.ads.review_title') }} #{{ $ad->id }} — {{ __('admin.ads.status_'.$ad->status) }}</h1>
        <p><a href="{{ route('admin.ads.review') }}">{{ __('admin.ads.review_title') }}</a></p>

        @if ($claimed)
            <p><strong>{{ __('admin.ads.in_review') }}</strong></p>
        @else
            <p>{{ __('admin.ads.claim_hint') }}</p>
        @endif

        <table>
            <tr><th>{{ __('admin.ads.column_title') }}</th><td>{{ $ad->title ?? '—' }}</td></tr>
            <tr><th>{{ __('admin.ads.column_price') }}</th><td>{{ $ad->price ?? '—' }}</td></tr>
            <tr><th>شناسه کاربر</th><td>{{ $ad->user_id }}</td></tr>
            <tr><th>توضیحات</th><td>{{ $ad->description }}</td></tr>
        </table>

        @if (! $claimed)
            <form method="POST" action="{{ route('admin.ads.review.approve', $ad->id) }}">
                @csrf
                <button type="submit">{{ __('admin.ads.action_approve') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.ads.review.reject', $ad->id) }}">
                @csrf
                <label>{{ __('admin.ads.reason_public_label') }}<input name="reason_public" required></label>
                <label>{{ __('admin.ads.reason_internal_label') }}<input name="reason_internal"></label>
                <button type="submit">{{ __('admin.ads.action_reject') }}</button>
            </form>
        @endif

        @if ($mine)
            <form method="POST" action="{{ route('admin.ads.review.release', $ad->id) }}">
                @csrf
                <button type="submit">{{ __('admin.ads.action_release') }}</button>
            </form>
        @endif

        <h2>{{ __('admin.ads.history_title') }}</h2>
        <ul>
            @foreach ($history as $row)
                <li>{{ $row->from_status ?? '—' }} → {{ $row->to_status }} ({{ $row->actor_type }})</li>
            @endforeach
        </ul>
    </main>
</body>
</html>
