<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.home.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.home.title') }}</h1>
        <p>{{ __('admin.home.welcome', ['name' => $admin->name]) }}</p>
        <p><small>{{ __('admin.home.roles') }}: {{ implode('، ', $admin->roleNames()) }}</small></p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        {{-- C §10.0: permission-filtered cards (C-T32) --}}
        @if ($admin->can('stats.view'))
            <section>
                <h2>{{ __('admin.home.cards.registrations') }}</h2>
                <p><strong>{{ $cards['registrations_today'] }}</strong></p>
            </section>
        @endif

        @if ($admin->can('audit.view'))
            <section>
                <h2>{{ __('admin.home.cards.health') }}</h2>
                @if ($cards['chain_status'] === 'ok')
                    <p style="color: green">{{ __('admin.home.chain_ok_short') }}</p>
                @elseif ($cards['chain_status'] === 'broken')
                    <p role="alert" style="color: red">{{ __('admin.home.chain_broken_short') }}</p>
                @else
                    <p>{{ __('admin.home.chain_unknown') }}</p>
                @endif
                <p>{{ __('admin.home.otp_24h', ['sent' => $cards['otp_sent_24h'], 'cap' => $cards['otp_cap_hourly']]) }}</p>
            </section>
        @endif

        @if ($admin->can('admins.manage'))
            <section>
                <h2>{{ __('admin.home.cards.security') }}</h2>
                @if ($cards['security_events_24h'] > 0)
                    <p role="alert" style="color: red">{{ __('admin.home.security_alert') }} ({{ $cards['security_events_24h'] }})</p>
                @else
                    <p>{{ __('admin.home.security_calm') }}</p>
                @endif
            </section>
        @endif

        {{-- C §9: menu skeleton — implemented pages link, others are placeholders --}}
        <nav>
            <ul>
                @if ($admin->can('ads.view'))
                    <li>{{ __('admin.menu.ads') }} — {{ __('admin.home.soon') }}</li>
                @endif
                @if ($admin->can('users.view'))
                    <li><a href="{{ route('admin.users') }}">{{ __('admin.menu.users') }}</a></li>
                @endif
                @if ($admin->can('reports.view'))
                    <li>{{ __('admin.menu.reports') }} — {{ __('admin.home.soon') }}</li>
                @endif
                @if ($admin->can('catalog.manage'))
                    <li>{{ __('admin.menu.catalog') }} — {{ __('admin.home.soon') }}</li>
                @endif
                @if ($admin->can('blog.view'))
                    <li>{{ __('admin.menu.blog') }} — {{ __('admin.home.soon') }}</li>
                @endif
                @if ($admin->can('settings.view'))
                    <li><a href="{{ route('admin.settings') }}">{{ __('admin.menu.settings') }}</a></li>
                @endif
                @if ($admin->can('audit.view'))
                    <li><a href="{{ route('admin.audit') }}">{{ __('admin.menu.audit') }}</a></li>
                @endif
                @if ($admin->can('admins.manage'))
                    <li><a href="{{ route('admin.admins') }}">{{ __('admin.menu.admins') }}</a></li>
                @endif
                <li><a href="{{ route('admin.account') }}">{{ __('admin.menu.account') }}</a></li>
            </ul>
        </nav>

        @if ($admin->must_change_password)
            <p><a href="{{ route('admin.password.form') }}">{{ __('admin.password.title') }}</a></p>
        @endif

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">{{ __('admin.logged_out_button') }}</button>
        </form>
    </main>
</body>
</html>
