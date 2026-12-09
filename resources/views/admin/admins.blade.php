@extends('layouts.admin')

@section('title', __('admin.management.title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant: back + title + the create shortcut --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.management.title') }}</h1>
        <a href="{{ route('admin.admins.create') }}" data-haptic="6"
           class="grid size-9 place-items-center rounded-full bg-brand text-onbrand" title="{{ __('admin.management.create_title') }}">
            <x-icon name="Plus" class="size-5"/>
        </a>
    </header>
@endsection

@section('content')
    {{-- C §10.15 — the owner-only management table: every action keeps its
        route, its re-auth password field and its reason field --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        <div class="mt-4 overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[980px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_name') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_email') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_role') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_status') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_2fa') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_last_login') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_sessions') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.management.column_actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($admins as $row)
                    @php($a = $row['model'])
                    <tr class="border-t border-line/60 align-top">
                        <td class="px-3 py-2.5 font-bold">{{ $a->name }}</td>
                        <td class="px-3 py-2.5 text-sub">{{ $a->email }}</td>
                        <td class="px-3 py-2.5">{{ implode(__('admin.home.comma').' ', $row['roles']) }}</td>
                        <td class="px-3 py-2.5">{{ __('admin.management.status_'.$a->status) }}</td>
                        <td class="px-3 py-2.5">{{ $a->hasTwoFactor() ? __('admin.management.2fa_on') : __('admin.management.2fa_off') }}</td>
                        <td class="px-3 py-2.5 tnum">{{ $a->last_login_at === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($a->last_login_at)) }}</td>
                        <td class="px-3 py-2.5 tnum">{{ $row['sessions'] }}</td>
                        <td class="px-3 py-2.5">
                            <div class="w-[300px] space-y-3">
                                <form method="POST" action="{{ route('admin.admins.role', $a) }}" class="grid grid-cols-[1fr_auto] gap-1.5">
                                    @csrf
                                    <input type="hidden" name="current_password" value="">
                                    <select name="role"
                                            class="h-9 w-full rounded-md2 border-2 border-transparent bg-field px-2 text-[12.5px] text-ink outline-none focus:border-ink">
                                        @foreach ($roles as $roleKey => $roleLabel)
                                            <option value="{{ $roleKey }}">{{ __('admin.roles.'.$roleKey) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" data-haptic="6" class="h-9 rounded-lg bg-field px-3 text-[12px] font-medium text-ink active:bg-line">{{ __('admin.management.role_button') }}</button>
                                    <div class="col-span-2 grid grid-cols-2 gap-1.5">
                                        <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                        <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}" autocomplete="current-password" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                    </div>
                                </form>
                                @if ($a->isActive())
                                    <form method="POST" action="{{ route('admin.admins.disable', $a) }}" class="grid grid-cols-[1fr_1fr_auto] gap-1.5">
                                        @csrf
                                        <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                        <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}" autocomplete="current-password" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                        <button type="submit" data-haptic="6" class="h-9 rounded-lg bg-field px-3 text-[12px] font-medium text-brand active:bg-line">{{ __('admin.management.disable_button') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.admins.enable', $a) }}" class="grid grid-cols-[1fr_1fr_auto] gap-1.5">
                                        @csrf
                                        <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                        <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}" autocomplete="current-password" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                        <button type="submit" data-haptic="6" class="h-9 rounded-lg bg-field px-3 text-[12px] font-medium text-ink active:bg-line">{{ __('admin.management.enable_button') }}</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.admins.2fa-reset', $a) }}" class="grid grid-cols-[1fr_1fr_auto] gap-1.5">
                                    @csrf
                                    <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                    <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}" autocomplete="current-password" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                    <button type="submit" data-haptic="6" class="h-9 rounded-lg bg-field px-3 text-[12px] font-medium text-ink active:bg-line">{{ __('admin.management.2fa_reset_button') }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.admins.logout-sessions', $a) }}" class="grid grid-cols-[1fr_1fr_auto] gap-1.5">
                                    @csrf
                                    <input name="reason" type="text" placeholder="{{ __('admin.management.reason_label') }}" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                    <input name="current_password" type="password" placeholder="{{ __('admin.account.reauth_label') }}" autocomplete="current-password" class="h-9 rounded-md2 border-2 border-transparent bg-field px-2 text-[12px] text-ink outline-none focus:border-ink">
                                    <button type="submit" data-haptic="6" class="h-9 rounded-lg bg-field px-3 text-[12px] font-medium text-ink active:bg-line">{{ __('admin.management.logout_sessions_button') }}</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
