@extends('layouts.admin')

@section('title', __('admin.account.title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.account.title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- C §10.16 — my account: the sessions/recovery/history contracts stay --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        {{-- C §10.16: active sessions of my own admin account --}}
        <x-section-title class="mt-4" :title="__('admin.account.sessions_title')"/>
        <div class="overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[480px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.account.session_column_id') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.account.session_column_ip') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.account.session_column_created') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.account.session_column_activity') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($sessions as $session)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5 tnum">
                            {{ substr((string) $session->id, 0, 8) }}
                            @if ((string) $session->id === $currentSid)
                                — {{ __('admin.account.current_session') }}
                            @endif
                        </td>
                        <td class="px-3 py-2.5 tnum text-sub">{{ $session->ip }}</td>
                        <td class="px-3 py-2.5 tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($session->created_at)) }}</td>
                        <td class="px-3 py-2.5 tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($session->last_activity)) }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="4" class="px-3 py-4 text-center text-sub">{{ __('admin.account.no_sessions') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('admin.account.logout-others') }}" class="mt-3">
            @csrf
            <button type="submit" data-haptic="6"
                    class="h-[42px] w-full rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('admin.account.others_logout_button') }}
            </button>
        </form>

        {{-- C §10.16: recovery codes regeneration (Re-auth) --}}
        <form method="POST" action="{{ route('admin.account.recovery-codes') }}" class="mt-6 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            <p class="py-[9px]">
                <span class="block text-[13.5px] font-bold">{{ __('admin.account.recovery_title') }}</span>
                <span class="mt-1 block text-[12.5px] leading-6 text-sub">{{ __('admin.account.recovery_intro') }}</span>
            </p>
            <div class="py-[9px]">
                <label for="current_password" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.account.reauth_label') }}</label>
                <x-input2 id="current_password" name="current_password" type="password" autocomplete="current-password"/>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.account.recovery_regenerate_button') }}</x-btn>
            </div>
        </form>

        {{-- C §10.16: my own login history (audit rows) --}}
        <x-section-title class="mt-6" :title="__('admin.account.history_title')"/>
        <div class="rounded-2xl bg-paper px-4 py-1 shadow-card">
            @forelse ($logins as $login)
                <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5 last:border-b-0">
                    <span class="text-[12.5px] font-medium tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($login->occurred_at)) }}</span>
                    <span class="text-[11px] text-dim tnum">UTC: {{ $login->occurred_at }}</span>
                </div>
            @empty
                <p class="py-3 text-[12.5px] text-sub">{{ __('admin.account.no_history') }}</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('admin.logout') }}" class="mt-6">
            @csrf
            <button type="submit" data-haptic="6"
                    class="h-[42px] w-full rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('admin.logged_out_button') }}
            </button>
        </form>
    </div>
@endsection
