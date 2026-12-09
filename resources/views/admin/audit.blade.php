@extends('layouts.admin')

@section('title', __('admin.audit.title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.audit.title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- C §10.14 chain banner + §21 filter card + the read-only table.
        All C contracts (roles, the UTC filters, the 25-per-page shape) stay --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if ($chain === null)
            <p role="status" class="rounded-2xl bg-field p-3 text-[12.5px] leading-6 text-sub">{{ __('admin.audit.chain_never_run') }}</p>
        @elseif ($chain['status'] === 'ok')
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ __('admin.audit.chain_ok', ['time' => $chain['checked_at'] ?? '']) }}</p>
        @else
            <p role="alert" class="rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ __('admin.audit.chain_broken', ['id' => $chain['first_bad_id'] ?? '—']) }}</p>
        @endif

        <form method="GET" action="{{ route('admin.audit') }}" class="mt-4 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_event') }}</p>
                <select name="event"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    <option value="">—</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @if (($filters['event'] ?? '') === $event) selected @endif>{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_actor_type') }}</p>
                <select name="actor_type"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    @foreach (['' => '—', 'admin' => 'admin', 'user' => 'user', 'guest' => 'guest', 'system' => 'system'] as $key => $label)
                        <option value="{{ $key }}" @if (($filters['actor_type'] ?? '') === $key) selected @endif>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2 py-[9px]">
                <div>
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_actor_id') }}</p>
                    <x-input2 name="actor_id" type="text" :value="$filters['actor_id'] ?? ''"/>
                </div>
                <div>
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_request_id') }}</p>
                    <x-input2 name="request_id" type="text" :value="$filters['request_id'] ?? ''"/>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2 py-[9px]">
                <div>
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_subject_type') }}</p>
                    <x-input2 name="subject_type" type="text" :value="$filters['subject_type'] ?? ''"/>
                </div>
                <div>
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_subject_id') }}</p>
                    <x-input2 name="subject_id" type="text" :value="$filters['subject_id'] ?? ''"/>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2 py-[9px]">
                <div>
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_from') }} (UTC)</p>
                    <x-input2 name="from" type="text" placeholder="2026-01-31 10:00" :value="$filters['from'] ? $filters['from']->format('Y-m-d H:i') : ''"/>
                </div>
                <div>
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.audit.filter_to') }} (UTC)</p>
                    <x-input2 name="to" type="text" placeholder="2026-01-31 11:00" :value="$filters['to'] ? $filters['to']->format('Y-m-d H:i') : ''"/>
                </div>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.audit.filter_submit') }}</x-btn>
            </div>
        </form>

        <p class="mt-3 text-[12.5px] leading-6 text-sub tnum">{{ __('admin.audit.total', ['total' => $total]) }} — {{ __('admin.audit.read_only_notice') }}</p>

        <div class="mt-3 overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[820px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_time') }} ({{ __('admin.audit.jalali') }})</th>
                    <th class="px-3 py-2.5 text-right font-semibold">UTC</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_event') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_actor') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_subject') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_request_id') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">meta</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5 tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($row->occurred_at)) }}</td>
                        <td class="px-3 py-2.5 tnum text-sub">{{ $row->occurred_at }}</td>
                        <td class="px-3 py-2.5 font-medium">{{ $row->event_type }}</td>
                        <td class="px-3 py-2.5 tnum">{{ $row->actor_type }}@if ($row->actor_id !== null) #{{ $row->actor_id }} @endif</td>
                        <td class="px-3 py-2.5 tnum">{{ $row->subject_type ?? '—' }}@if ($row->subject_id !== null) #{{ $row->subject_id }} @endif</td>
                        <td class="px-3 py-2.5 tnum text-sub">{{ $row->request_id ?? '—' }}</td>
                        <td class="px-3 py-2.5"><code class="text-[11px] text-sub">{{ $row->meta }}</code></td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="7" class="px-3 py-4 text-center text-sub">{{ __('admin.audit.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- pagination: 25 per page (C §8.6) --}}
        @php($currentQuery = request()->query())
        <nav class="mt-3 flex items-center justify-between rounded-2xl bg-paper px-4 py-3 shadow-card">
            @if ($page > 1)
                <a href="{{ route('admin.audit', array_merge($currentQuery, ['page' => $page - 1])) }}" data-haptic="5"
                   class="grid size-8 place-items-center rounded-lg bg-field text-sub">
                    <x-icon name="ChevronRight" class="size-4"/>
                </a>
            @else
                <span class="size-8"></span>
            @endif
            <span class="text-[11.5px] text-sub tnum">{{ __('admin.audit.page_of', ['page' => $page, 'pages' => $pages]) }}</span>
            @if ($page < $pages)
                <a href="{{ route('admin.audit', array_merge($currentQuery, ['page' => $page + 1])) }}" data-haptic="5"
                   class="grid size-8 place-items-center rounded-lg bg-field text-sub">
                    <x-icon name="ChevronLeft" class="size-4"/>
                </a>
            @else
                <span class="size-8"></span>
            @endif
        </nav>
    </div>
@endsection
