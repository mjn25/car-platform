@extends('layouts.admin')

@section('title', __('admin.users.title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.users.title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- §21 — the query filter card; the C contracts (C-T17 masking,
        the GET query, the pagination shape) stay untouched --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <form method="GET" action="{{ route('admin.users') }}"
              class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.filter_search') }}</p>
                <x-input2 name="search" type="text" :value="$filters['search']"/>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.filter_type') }}</p>
                <select name="type"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    <option value="">—</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @if ($filters['type'] === $type) selected @endif>{{ __('identity.registration.types.'.$type.'.label') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.filter_status') }}</p>
                <select name="status"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    <option value="">—</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @if ($filters['status'] === $status) selected @endif>{{ __('admin.users.status_'.$status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.users.filter_verified') }}</p>
                <select name="verified"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    <option value="">—</option>
                    <option value="verified" @if ($filters['verified'] === 'verified') selected @endif>{{ __('admin.users.verified') }}</option>
                    <option value="unverified" @if ($filters['verified'] === 'unverified') selected @endif>{{ __('admin.users.unverified') }}</option>
                </select>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.audit.filter_submit') }}</x-btn>
            </div>
        </form>

        <p class="mt-3 text-[12.5px] text-sub tnum">{{ __('admin.audit.total', ['total' => $total]) }}</p>

        <div class="mt-3 overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[760px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_public_id') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_phone') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_name') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_type') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_status') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_verified') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_created') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.users.column_last_login') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $user)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5 tnum"><a href="{{ route('admin.users.file', $user->publicId) }}" class="font-bold text-brand">{{ $user->publicId }}</a></td>
                        {{-- C-T17: masked by default --}}
                        <td class="px-3 py-2.5 tnum">{{ \App\Modules\Core\Support\Phone::mask($user->phone) }}</td>
                        <td class="px-3 py-2.5">{{ $user->name ?? ($user->businessName ?? '—') }}</td>
                        <td class="px-3 py-2.5">{{ __('identity.registration.types.'.$user->type.'.label') }}</td>
                        <td class="px-3 py-2.5">{{ __('admin.users.status_'.$user->status) }}</td>
                        <td class="px-3 py-2.5">{{ $user->phoneVerified ? __('admin.users.verified') : __('admin.users.unverified') }}</td>
                        <td class="px-3 py-2.5">—</td>
                        <td class="px-3 py-2.5 tnum">{{ $user->lastLoginAt === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($user->lastLoginAt)) }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="8" class="px-3 py-4 text-center text-sub">{{ __('admin.audit.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @php($currentQuery = request()->query())
        <nav class="mt-3 flex items-center justify-between rounded-2xl bg-paper px-4 py-3 shadow-card">
            @if ($page > 1)
                <a href="{{ route('admin.users', array_merge($currentQuery, ['page' => $page - 1])) }}" data-haptic="5"
                   class="grid size-8 place-items-center rounded-lg bg-field text-sub">
                    <x-icon name="ChevronRight" class="size-4"/>
                </a>
            @else
                <span class="size-8"></span>
            @endif
            <span class="text-[11.5px] text-sub tnum">{{ __('admin.audit.page_of', ['page' => $page, 'pages' => $pages]) }}</span>
            @if ($page < $pages)
                <a href="{{ route('admin.users', array_merge($currentQuery, ['page' => $page + 1])) }}" data-haptic="5"
                   class="grid size-8 place-items-center rounded-lg bg-field text-sub">
                    <x-icon name="ChevronLeft" class="size-4"/>
                </a>
            @else
                <span class="size-8"></span>
            @endif
        </nav>
    </div>
@endsection
