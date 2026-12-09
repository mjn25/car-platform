@extends('layouts.admin')

@section('title', __('admin.settings.history_title', ['key' => $key]))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.settings') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.settings.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[15px] font-bold">{{ __('admin.settings.history_title', ['key' => $key]) }}</h1>
    </header>
@endsection

@section('content')
    {{-- the append-only change history of one settings key --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <div class="overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[520px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.history_column_time') }} (UTC)</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.history_column_old') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.history_column_new') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.history_column_by') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.settings.history_column_reason') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5 tnum text-sub">{{ $row->changed_at }}</td>
                        <td class="px-3 py-2.5"><code class="text-[11px] text-sub">{{ $row->old_value }}</code></td>
                        <td class="px-3 py-2.5"><code class="text-[11px] text-sub">{{ $row->new_value }}</code></td>
                        <td class="px-3 py-2.5 tnum">{{ $row->changed_by_admin_id ?? '—' }}</td>
                        <td class="px-3 py-2.5">{{ $row->reason }}</td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="5" class="px-3 py-4 text-center text-sub">{{ __('admin.settings.history_empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
