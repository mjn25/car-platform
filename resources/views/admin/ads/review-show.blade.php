@extends('layouts.admin')

@section('title', __('admin.ads.review_title').' #'.$ad->id)

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.ads.review') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.ads.review_title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold tnum">{{ __('admin.ads.review_title') }} #{{ $ad->id }} — {{ __('admin.ads.status_'.$ad->status) }}</h1>
    </header>
@endsection

@section('content')
    {{-- the review workspace: the claim notice, the approve/reject/release
        routes and the XSS-escaped description rendering stay untouched --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if ($claimed)
            <p class="rounded-2xl bg-warn-soft p-3 text-[12.5px] leading-6 text-ink"><strong>{{ __('admin.ads.in_review') }}</strong></p>
        @else
            <p class="rounded-2xl bg-field p-3 text-[12.5px] leading-6 text-sub">{{ __('admin.ads.claim_hint') }}</p>
        @endif

        <div class="mt-4 rounded-2xl bg-paper px-4 shadow-card">
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.column_title') }}</span>
                <span class="text-[12.5px] font-medium">{{ $ad->title ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.column_price') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->price ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.user_id') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->user_id }}</span>
            </div>
            <div class="py-2.5">
                <span class="block text-[12.5px] text-sub">{{ __('ads.field.description') }}</span>
                <span class="mt-1 block text-[12.5px] leading-6">{{ $ad->description }}</span>
            </div>
        </div>

        @if (! $claimed)
            <form method="POST" action="{{ route('admin.ads.review.approve', $ad->id) }}" class="mt-3">
                @csrf
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.ads.action_approve') }}</x-btn>
            </form>
            <form method="POST" action="{{ route('admin.ads.review.reject', $ad->id) }}" class="mt-3 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                @csrf
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.reason_public_label') }}</p>
                    <x-input2 name="reason_public" type="text" required/>
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.reason_internal_label') }}</p>
                    <x-input2 name="reason_internal" type="text"/>
                </div>
                <div class="py-[9px]">
                    <x-btn type="submit" size="md" class="w-full">{{ __('admin.ads.action_reject') }}</x-btn>
                </div>
            </form>
        @endif

        @if ($mine)
            <form method="POST" action="{{ route('admin.ads.review.release', $ad->id) }}" class="mt-3">
                @csrf
                <button type="submit" data-haptic="6"
                        class="h-[42px] w-full rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                    {{ __('admin.ads.action_release') }}
                </button>
            </form>
        @endif

        <x-section-title class="mt-6" :title="__('admin.ads.history_title')"/>
        <div class="rounded-2xl bg-paper px-4 py-1 shadow-card">
            @forelse ($history as $row)
                <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5 last:border-b-0">
                    <span class="text-[12.5px] font-medium tnum">{{ $row->from_status ?? '—' }} → {{ $row->to_status }}</span>
                    <span class="text-[11px] text-dim">{{ $row->actor_type }}</span>
                </div>
            @empty
                <p class="py-3 text-[12.5px] text-sub">{{ __('admin.audit.empty') }}</p>
            @endforelse
        </div>
    </div>
@endsection
