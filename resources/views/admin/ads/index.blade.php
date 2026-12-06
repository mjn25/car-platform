<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.ads.list_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.ads.list_title') }}</h1>
        <p><a href="{{ route('admin.home') }}">{{ __('admin.home.title') }}</a> |
            <a href="{{ route('admin.ads.review') }}">{{ __('admin.ads.review_title') }}</a></p>

        <form method="GET" action="{{ route('admin.ads') }}">
            <label>{{ __('admin.ads.filter_status') }}
                <select name="status">
                    <option value="">—</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @if ($filters['status'] === $status) selected @endif>{{ __('admin.ads.status_'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('admin.ads.filter_search') }}
                <input name="search" type="text" value="{{ $filters['search'] }}">
            </label>
            <button type="submit">{{ __('admin.audit.filter_submit') }}</button>
        </form>

        @if ($ads->isEmpty())
            <p>{{ __('admin.ads.list_empty') }}</p>
        @else
            <table>
                <tr>
                    <th>{{ __('admin.ads.column_id') }}</th>
                    <th>{{ __('admin.ads.column_title') }}</th>
                    <th>{{ __('admin.ads.column_status') }}</th>
                    <th>{{ __('admin.ads.column_price') }}</th>
                    <th></th>
                </tr>
                @foreach ($ads as $ad)
                    <tr>
                        <td>{{ $ad->id }}</td>
                        <td>{{ $ad->title ?? '—' }}</td>
                        <td>{{ __('admin.ads.status_'.$ad->status) }}</td>
                        <td>{{ $ad->price ?? '—' }}</td>
                        <td>
                            <a href="{{ route('admin.ads.show', $ad->id) }}">{{ __('admin.ads.action_view') }}</a>
                            @if ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_ACTIVE || $ad->status === \App\Modules\Ads\Models\Ad::STATUS_PENDING_REVIEW)
                                <form method="POST" action="{{ route('admin.ads.suspend', $ad->id) }}" onsubmit="return confirm('{{ __('admin.ads.action_suspend') }}')">
                                    @csrf
                                    <input type="hidden" name="reason_public" value="{{ __('admin.ads.action_suspend') }}">
                                    <input type="hidden" name="reason" value="{{ __('admin.ads.action_suspend') }}">
                                    <button type="submit">{{ __('admin.ads.action_suspend') }}</button>
                                </form>
                            @elseif ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_SUSPENDED)
                                <form method="POST" action="{{ route('admin.ads.unsuspend', $ad->id) }}">
                                    @csrf
                                    <button type="submit">{{ __('admin.ads.action_unsuspend') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </main>
</body>
</html>
