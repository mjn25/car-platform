@extends('layouts.admin')

@section('title', __('admin.home.title'))

@section('adminbar')
    {{-- §11 app bar, admin variant: the lockup plus the roles badges --}}
    <header class="sticky top-0 z-30 border-b border-line bg-paper">
        <div class="flex h-12 items-center justify-between px-4">
            <span class="flex items-center gap-2">
                <x-brand-mark/>
                <span class="text-[13px] font-bold">{{ __('admin.home.title') }}</span>
            </span>
            <span class="flex items-center gap-1.5">
                @foreach ($admin->roleNames() as $role)
                    <x-bdg tone="off">{{ $role }}</x-bdg>
                @endforeach
            </span>
        </div>
    </header>
@endsection

@section('content')
    {{-- C §10.0: the permission-filtered dashboard cards (C-T32), restyled
        as §24 stat cards — the C tests keep asserting the same labels --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <h1 class="text-[17px] font-bold">{{ __('admin.home.title') }}</h1>
        <p class="mt-1 text-[12.5px] leading-6 text-sub">
            {{ __('admin.home.welcome', ['name' => $admin->name]) }}
        </p>
        <p class="mt-0.5 text-[11px] leading-6 text-dim">{{ __('admin.home.roles') }}: {{ implode(__('admin.home.comma').' ', $admin->roleNames()) }}</p>

        @if (session('status'))
            <p role="status" class="mt-3 rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        <div class="mt-4 grid grid-cols-2 gap-2">
            @if ($admin->can('stats.view'))
                <a href="{{ route('admin.users') }}" data-haptic="6"
                   class="rounded-2xl border border-ink bg-paper p-3 text-center shadow-card transition-transform active:scale-[0.97]">
                    <p class="text-[20px] font-bold tnum">{{ $cards['registrations_today'] }}</p>
                    <p class="mt-1 text-[11px] font-bold text-ink">{{ __('admin.home.cards.registrations') }}</p>
                </a>
            @endif

            @if ($admin->can('audit.view'))
                <div class="rounded-2xl border {{ $cards['chain_status'] === 'broken' ? 'border-destructive' : 'border-ink/40' }} bg-paper p-3 text-center shadow-card">
                    @if ($cards['chain_status'] === 'ok')
                        <p class="text-[20px] font-bold text-ok">✓</p>
                    @elseif ($cards['chain_status'] === 'broken')
                        <p class="text-[20px] font-bold text-brand">!</p>
                    @else
                        <p class="text-[20px] font-bold text-sub">–</p>
                    @endif
                    <p class="mt-1 text-[11px] font-bold text-ink">{{ __('admin.home.cards.health') }}</p>
                    @if ($cards['chain_status'] === 'ok')
                        <p class="mt-0.5 text-[11px] text-ok">{{ __('admin.home.chain_ok_short') }}</p>
                    @elseif ($cards['chain_status'] === 'broken')
                        <p role="alert" class="mt-0.5 text-[11px] text-brand">{{ __('admin.home.chain_broken_short') }}</p>
                    @else
                        <p class="mt-0.5 text-[11px] text-sub">{{ __('admin.home.chain_unknown') }}</p>
                    @endif
                    <p class="mt-1 text-[11px] leading-6 text-dim tnum">{{ __('admin.home.otp_24h', ['sent' => $cards['otp_sent_24h'], 'cap' => $cards['otp_cap_hourly']]) }}</p>
                </div>
            @endif

            @if ($admin->can('admins.manage'))
                <div class="rounded-2xl border {{ $cards['security_events_24h'] > 0 ? 'border-destructive' : 'border-ink/40' }} bg-paper p-3 text-center shadow-card">
                    <p class="text-[20px] font-bold tnum {{ $cards['security_events_24h'] > 0 ? 'text-brand' : 'text-ok' }}">{{ $cards['security_events_24h'] }}</p>
                    <p class="mt-1 text-[11px] font-bold text-ink">{{ __('admin.home.cards.security') }}</p>
                    @if ($cards['security_events_24h'] > 0)
                        <p role="alert" class="mt-0.5 text-[11px] text-brand">{{ __('admin.home.security_alert') }}</p>
                    @else
                        <p class="mt-0.5 text-[11px] text-ok">{{ __('admin.home.security_calm') }}</p>
                    @endif
                </div>
            @endif
        </div>

        {{-- §24 shortcuts — the two quick buttons --}}
        <div class="mt-4 grid grid-cols-2 gap-2">
            @if ($admin->can('ads.view'))
                <a href="{{ route('admin.ads') }}" data-haptic="6"
                   class="grid h-[42px] place-items-center rounded-full bg-brand text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('admin.ads.list_title') }}
                </a>
            @endif
            @if ($admin->can('audit.view'))
                <a href="{{ route('admin.audit') }}" data-haptic="6"
                   class="grid h-[42px] place-items-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                    {{ __('admin.menu.audit') }}
                </a>
            @endif
        </div>

        {{-- C §9: menu skeleton — implemented pages link, others placeholders --}}
        <nav class="mt-4 rounded-2xl bg-paper shadow-card">
            @if ($admin->can('ads.view'))
                <x-menu-row icon="CarFront" :label="__('admin.menu.ads')" :href="route('admin.ads')"/>
            @endif
            @if ($admin->can('ads.create_for_user'))
                <x-menu-row icon="XPlusCircle" :label="__('admin.menu.ads_create')" :href="route('admin.ads.create')"/>
            @endif
            @if ($admin->can('users.view'))
                <x-menu-row icon="Users" :label="__('admin.menu.users')" :href="route('admin.users')"/>
            @endif
            @if ($admin->can('users.create'))
                <x-menu-row icon="XPlusCircle" :label="__('admin.menu.users_create')" :href="route('admin.users.create')"/>
            @endif
            @if ($admin->can('reports.view'))
                <span class="flex min-h-14 items-center gap-3 border-b border-line/60 px-4">
                    <x-icon name="BarChart3" class="size-5 shrink-0 text-sub"/>
                    <span class="flex-1 truncate text-[13.5px] font-medium">{{ __('admin.menu.reports') }}</span>
                    <x-bdg tone="off">{{ __('admin.home.soon') }}</x-bdg>
                </span>
            @endif
            @if ($admin->can('catalog.manage'))
                <span class="flex min-h-14 items-center gap-3 border-b border-line/60 px-4">
                    <x-icon name="Database" class="size-5 shrink-0 text-sub"/>
                    <span class="flex-1 truncate text-[13.5px] font-medium">{{ __('admin.menu.catalog') }}</span>
                    <x-bdg tone="off">{{ __('admin.home.soon') }}</x-bdg>
                </span>
            @endif
            @if ($admin->can('blog.view'))
                <x-menu-row icon="Newspaper" :label="__('admin.menu.blog')" :href="route('admin.blog')"/>
            @endif
            @if ($admin->can('settings.view'))
                <x-menu-row icon="Settings" :label="__('admin.menu.settings')" :href="route('admin.settings')"/>
            @endif
            @if ($admin->can('audit.view'))
                <x-menu-row icon="FileText" :label="__('admin.menu.audit')" :href="route('admin.audit')"/>
            @endif
            @if ($admin->can('admins.manage'))
                <x-menu-row icon="ShieldCheck" :label="__('admin.menu.admins')" :href="route('admin.admins')"/>
            @endif
            <x-menu-row icon="KeyRound" :label="__('admin.menu.account')" :href="route('admin.account')"/>
        </nav>

        @if ($admin->must_change_password)
            <a href="{{ route('admin.password.form') }}" data-haptic="6"
               class="mt-4 grid h-[42px] w-full place-items-center rounded-full bg-warn-soft text-[13.5px] font-medium text-ink">
                {{ __('admin.password.title') }}
            </a>
        @endif

        <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">
            @csrf
            <button type="submit" data-haptic="6"
                    class="h-[42px] w-full rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('admin.logged_out_button') }}
            </button>
        </form>
    </div>
@endsection
