<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.audit.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.audit.title') }}</h1>
        <p><a href="{{ route('admin.home') }}">{{ __('admin.home.title') }}</a></p>

        {{-- C §10.14: chain-status banner (result of the last audit:verify) --}}
        @if ($chain === null)
            <p role="status">{{ __('admin.audit.chain_never_run') }}</p>
        @elseif ($chain['status'] === 'ok')
            <p role="status" style="color: green">{{ __('admin.audit.chain_ok', ['time' => $chain['checked_at'] ?? '']) }}</p>
        @else
            <p role="alert" style="color: red">{{ __('admin.audit.chain_broken', ['id' => $chain['first_bad_id'] ?? '—']) }}</p>
        @endif

        <form method="GET" action="{{ route('admin.audit') }}">
            <label>{{ __('admin.audit.filter_event') }}
                <select name="event">
                    <option value="">—</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @if (($filters['event'] ?? '') === $event) selected @endif>{{ $event }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('admin.audit.filter_actor_type') }}
                <select name="actor_type">
                    @foreach (['' => '—', 'admin' => 'admin', 'user' => 'user', 'guest' => 'guest', 'system' => 'system'] as $key => $label)
                        <option value="{{ $key }}" @if (($filters['actor_type'] ?? '') === $key) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('admin.audit.filter_actor_id') }}
                <input name="actor_id" type="text" value="{{ $filters['actor_id'] ?? '' }}">
            </label>
            <label>{{ __('admin.audit.filter_subject_type') }}
                <input name="subject_type" type="text" value="{{ $filters['subject_type'] ?? '' }}">
            </label>
            <label>{{ __('admin.audit.filter_subject_id') }}
                <input name="subject_id" type="text" value="{{ $filters['subject_id'] ?? '' }}">
            </label>
            <label>{{ __('admin.audit.filter_request_id') }}
                <input name="request_id" type="text" value="{{ $filters['request_id'] ?? '' }}">
            </label>
            <label>{{ __('admin.audit.filter_from') }} (UTC)
                <input name="from" type="text" placeholder="2026-01-31 10:00" value="{{ $filters['from'] ? $filters['from']->format('Y-m-d H:i') : '' }}">
            </label>
            <label>{{ __('admin.audit.filter_to') }} (UTC)
                <input name="to" type="text" placeholder="2026-01-31 11:00" value="{{ $filters['to'] ? $filters['to']->format('Y-m-d H:i') : '' }}">
            </label>
            <button type="submit">{{ __('admin.audit.filter_submit') }}</button>
        </form>

        <p>{{ __('admin.audit.total', ['total' => $total]) }} — {{ __('admin.audit.read_only_notice') }}</p>

        <table border="1">
            <thead>
            <tr>
                <th>{{ __('admin.audit.column_time') }} (شمسی)</th>
                <th>UTC</th>
                <th>{{ __('admin.audit.column_event') }}</th>
                <th>{{ __('admin.audit.column_actor') }}</th>
                <th>{{ __('admin.audit.column_subject') }}</th>
                <th>{{ __('admin.audit.column_request_id') }}</th>
                <th>meta</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($row->occurred_at)) }}</td>
                    <td>{{ $row->occurred_at }}</td>
                    <td>{{ $row->event_type }}</td>
                    <td>{{ $row->actor_type }}@if ($row->actor_id !== null) #{{ $row->actor_id }} @endif</td>
                    <td>{{ $row->subject_type ?? '—' }}@if ($row->subject_id !== null) #{{ $row->subject_id }} @endif</td>
                    <td>{{ $row->request_id ?? '—' }}</td>
                    <td><code>{{ $row->meta }}</code></td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('admin.audit.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>

        {{-- pagination: 25 per page (C §8.6) --}}
        @php($currentQuery = request()->query())
        <nav>
            @if ($page > 1)
                <a href="{{ route('admin.audit', array_merge($currentQuery, ['page' => $page - 1])) }}">{{ __('admin.audit.prev_page') }}</a>
            @endif
            <span>{{ __('admin.audit.page_of', ['page' => $page, 'pages' => $pages]) }}</span>
            @if ($page < $pages)
                <a href="{{ route('admin.audit', array_merge($currentQuery, ['page' => $page + 1])) }}">{{ __('admin.audit.next_page') }}</a>
            @endif
        </nav>
    </main>
</body>
</html>
