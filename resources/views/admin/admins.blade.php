<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.management.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.management.title') }}</h1>
        <p><a href="{{ route('admin.home') }}">{{ __('admin.home.title') }}</a> |
            <a href="{{ route('admin.admins.create') }}">{{ __('admin.management.create_title') }}</a></p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <table border="1">
            <thead>
            <tr>
                <th>{{ __('admin.management.column_name') }}</th>
                <th>{{ __('admin.management.column_email') }}</th>
                <th>{{ __('admin.management.column_role') }}</th>
                <th>{{ __('admin.management.column_status') }}</th>
                <th>{{ __('admin.management.column_2fa') }}</th>
                <th>{{ __('admin.management.column_last_login') }}</th>
                <th>{{ __('admin.management.column_sessions') }}</th>
                <th>{{ __('admin.management.column_actions') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($admins as $row)
                @php($a = $row['model'])
                <tr>
                    <td>{{ $a->name }}</td>
                    <td>{{ $a->email }}</td>
                    <td>{{ implode('، ', $row['roles']) }}</td>
                    <td>{{ __('admin.management.status_'.$a->status) }}</td>
                    <td>{{ $a->hasTwoFactor() ? __('admin.management.2fa_on') : __('admin.management.2fa_off') }}</td>
                    <td>{{ $a->last_login_at === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($a->last_login_at)) }}</td>
                    <td>{{ $row['sessions'] }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.admins.role', $a) }}">
                            @csrf
                            <input type="hidden" name="current_password" value="">
                            <select name="role">
                                @foreach ($roles as $roleKey => $roleLabel)
                                    <option value="{{ $roleKey }}">{{ __('admin.roles.'.$roleKey) }}</option>
                                @endforeach
                            </select>
                            <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}">
                            <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}">
                            <button type="submit">{{ __('admin.management.role_button') }}</button>
                        </form>
                        @if ($a->isActive())
                            <form method="POST" action="{{ route('admin.admins.disable', $a) }}">
                                @csrf
                                <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}">
                                <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}">
                                <button type="submit">{{ __('admin.management.disable_button') }}</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.admins.enable', $a) }}">
                                @csrf
                                <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}">
                                <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}">
                                <button type="submit">{{ __('admin.management.enable_button') }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.admins.2fa-reset', $a) }}">
                            @csrf
                            <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}">
                            <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}">
                            <button type="submit">{{ __('admin.management.2fa_reset_button') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.admins.logout-sessions', $a) }}">
                            @csrf
                            <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}">
                            <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}">
                            <button type="submit">{{ __('admin.management.logout_sessions_button') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </main>
</body>
</html>
