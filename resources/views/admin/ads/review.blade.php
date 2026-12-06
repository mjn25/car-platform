<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.ads.review_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.ads.review_title') }}</h1>
        <p><a href="{{ route('admin.ads') }}">{{ __('admin.ads.list_title') }}</a></p>

        @if (session('status'))<p>{{ session('status') }}</p>@endif

        @if ($ads->isEmpty())
            <p>{{ __('admin.ads.review_empty') }}</p>
        @else
            <table>
                <tr>
                    <th>{{ __('admin.ads.column_id') }}</th>
                    <th>{{ __('admin.ads.column_title') }}</th>
                    <th>{{ __('admin.ads.column_pending_since') }}</th>
                    <th></th>
                </tr>
                @foreach ($ads as $ad)
                    <tr>
                        <td>{{ $ad->id }}</td>
                        <td>{{ $ad->title ?? '—' }}</td>
                        <td>{{ $ad->pending_since?->format('Y-m-d H:i') ?? '—' }}
                            @if (isset($claims[$ad->id]) && (int) $claims[$ad->id]->admin_id === $adminId) (شما) @endif</td>
                        <td><a href="{{ route('admin.ads.review.show', $ad->id) }}">{{ __('admin.ads.action_review') }}</a></td>
                    </tr>
                @endforeach
            </table>
        @endif
    </main>
</body>
</html>
