<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.account.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.account.title') }}</h1>
        <p><a href="{{ route('admin.home') }}">{{ __('admin.home.title') }}</a></p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        {{-- C §10.16: active sessions of my own admin account --}}
        <section>
            <h2>{{ __('admin.account.sessions_title') }}</h2>
            <table border="1">
                <thead>
                <tr>
                    <th>{{ __('admin.account.session_column_id') }}</th>
                    <th>{{ __('admin.account.session_column_ip') }}</th>
                    <th>{{ __('admin.account.session_column_created') }}</th>
                    <th>{{ __('admin.account.session_column_activity') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($sessions as $session)
                    <tr>
                        <td>
                            {{ substr((string) $session->id, 0, 8) }}
                            @if ((string) $session->id === $currentSid)
                                — {{ __('admin.account.current_session') }}
                            @endif
                        </td>
                        <td>{{ $session->ip }}</td>
                        <td>{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($session->created_at)) }}</td>
                        <td>{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($session->last_activity)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ __('admin.account.no_sessions') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            <form method="POST" action="{{ route('admin.account.logout-others') }}">
                @csrf
                <button type="submit">{{ __('admin.account.others_logout_button') }}</button>
            </form>
        </section>

        {{-- C §10.16: recovery codes regeneration (Re-auth) --}}
        <section>
            <h2>{{ __('admin.account.recovery_title') }}</h2>
            <p>{{ __('admin.account.recovery_intro') }}</p>
            <form method="POST" action="{{ route('admin.account.recovery-codes') }}">
                @csrf
                <label for="current_password">{{ __('admin.account.reauth_label') }}</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                <button type="submit">{{ __('admin.account.recovery_regenerate_button') }}</button>
            </form>
        </section>

        {{-- C §10.16: my own login history (audit rows) --}}
        <section>
            <h2>{{ __('admin.account.history_title') }}</h2>
            <ul>
                @forelse ($logins as $login)
                    <li>
                        {{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($login->occurred_at)) }}
                        (UTC: {{ $login->occurred_at }})
                    </li>
                @empty
                    <li>{{ __('admin.account.no_history') }}</li>
                @endforelse
            </ul>
        </section>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">{{ __('admin.logged_out_button') }}</button>
        </form>
    </main>
</body>
</html>
