@extends('layouts.admin')

@section('title', __('admin.users.timeline_title', ['id' => $user->publicId]))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.users.file', $user->publicId) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.users.file_title', ['id' => $user->publicId]) }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold tnum">{{ __('admin.users.timeline_title', ['id' => $user->publicId]) }}</h1>
    </header>
@endsection

@section('content')
    {{-- C §11.4: operational timeline — events only, NO IP/UA --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <p class="text-[12.5px] leading-6 text-sub">{{ __('admin.users.timeline_notice') }}</p>

        <div class="mt-4 overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[440px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_time') }} ({{ __('admin.audit.jalali') }})</th>
                    <th class="px-3 py-2.5 text-right font-semibold">UTC</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.audit.column_event') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($events as $event)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5 tnum">{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($event->occurred_at)) }}</td>
                        <td class="px-3 py-2.5 tnum text-sub">{{ $event->occurred_at }}</td>
                        <td class="px-3 py-2.5 font-medium">{{ $event->event_type }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="3" class="px-3 py-4 text-center text-sub">{{ __('admin.audit.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
