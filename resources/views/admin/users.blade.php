<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.users.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.users.title') }}</h1>
        <p><a href="{{ route('admin.home') }}">{{ __('admin.home.title') }}</a></p>

        <form method="GET" action="{{ route('admin.users') }}">
            <label>{{ __('admin.users.filter_search') }}
                <input name="search" type="text" value="{{ $filters['search'] }}">
            </label>
            <label>{{ __('admin.users.filter_type') }}
                <select name="type">
                    <option value="">—</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @if ($filters['type'] === $type) selected @endif>{{ __('identity.registration.types.'.$type.'.label') }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('admin.users.filter_status') }}
                <select name="status">
                    <option value="">—</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @if ($filters['status'] === $status) selected @endif>{{ __('admin.users.status_'.$status) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('admin.users.filter_verified') }}
                <select name="verified">
                    <option value="">—</option>
                    <option value="verified" @if ($filters['verified'] === 'verified') selected @endif>{{ __('admin.users.verified') }}</option>
                    <option value="unverified" @if ($filters['verified'] === 'unverified') selected @endif>{{ __('admin.users.unverified') }}</option>
                </select>
            </label>
            <button type="submit">{{ __('admin.audit.filter_submit') }}</button>
        </form>

        <p>{{ __('admin.audit.total', ['total' => $total]) }}</p>

        <table border="1">
            <thead>
            <tr>
                <th>{{ __('admin.users.column_public_id') }}</th>
                <th>{{ __('admin.users.column_phone') }}</th>
                <th>{{ __('admin.users.column_name') }}</th>
                <th>{{ __('admin.users.column_type') }}</th>
                <th>{{ __('admin.users.column_status') }}</th>
                <th>{{ __('admin.users.column_verified') }}</th>
                <th>{{ __('admin.users.column_created') }}</th>
                <th>{{ __('admin.users.column_last_login') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $user)
                <tr>
                    <td><a href="{{ route('admin.users.file', $user->publicId) }}">{{ $user->publicId }}</a></td>
                    {{-- C-T17: masked by default --}}
                    <td>{{ \App\Modules\Core\Support\Phone::mask($user->phone) }}</td>
                    <td>{{ $user->name ?? ($user->businessName ?? '—') }}</td>
                    <td>{{ __('identity.registration.types.'.$user->type.'.label') }}</td>
                    <td>{{ __('admin.users.status_'.$user->status) }}</td>
                    <td>{{ $user->phoneVerified ? __('admin.users.verified') : __('admin.users.unverified') }}</td>
                    <td>—</td>
                    <td>{{ $user->lastLoginAt === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($user->lastLoginAt)) }}</td>
                </tr>
            @empty
                <tr><td colspan="8">{{ __('admin.audit.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>

        <nav>
            @php($currentQuery = request()->query())
            @if ($page > 1)
                <a href="{{ route('admin.users', array_merge($currentQuery, ['page' => $page - 1])) }}">{{ __('admin.audit.prev_page') }}</a>
            @endif
            <span>{{ __('admin.audit.page_of', ['page' => $page, 'pages' => $pages]) }}</span>
            @if ($page < $pages)
                <a href="{{ route('admin.users', array_merge($currentQuery, ['page' => $page + 1])) }}">{{ __('admin.audit.next_page') }}</a>
            @endif
        </nav>
    </main>
</body>
</html>
