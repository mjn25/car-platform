@extends('layouts.admin')

@section('title', __('admin.ads.review_title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.ads') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.ads.list_title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.ads.review_title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- the review queue: the soft-claim contract (E) stays byte-compatible --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))<p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>@endif

        @if ($ads->isEmpty())
            <p class="mt-4 text-center text-[13px] text-sub">{{ __('admin.ads.review_empty') }}</p>
        @else
            <div class="mt-4 overflow-x-auto rounded-2xl bg-paper shadow-card">
                <table class="w-full min-w-[480px] text-[12.5px]">
                    <thead>
                    <tr class="bg-field text-[11.5px] text-sub">
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.ads.column_id') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.ads.column_title') }}</th>
                        <th class="px-3 py-2.5 text-right font-semibold">{{ __('admin.ads.column_pending_since') }}</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($ads as $ad)
                        <tr class="border-t border-line/60">
                            <td class="px-3 py-2.5 tnum font-bold">{{ $ad->id }}</td>
                            <td class="px-3 py-2.5">{{ $ad->title ?? '—' }}</td>
                            <td class="px-3 py-2.5 tnum">
                                {{ $ad->pending_since?->format('Y-m-d H:i') ?? '—' }}
                                @if (isset($claims[$ad->id]) && (int) $claims[$ad->id]->admin_id === $adminId) ({{ __('admin.ads.claimed_you') }}) @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <a href="{{ route('admin.ads.review.show', $ad->id) }}" data-haptic="5"
                                   class="grid size-8 place-items-center rounded-lg bg-field text-sub" title="{{ __('admin.ads.action_review') }}">
                                    <x-icon name="ChevronLeft" class="size-4"/>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
