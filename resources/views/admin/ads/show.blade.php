@extends('layouts.admin')

@section('title', __('admin.ads.title').' #'.$ad->id)

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.ads') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.ads.list_title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold tnum">{{ __('admin.ads.title') }} #{{ $ad->id }} — {{ __('admin.ads.status_'.$ad->status) }}</h1>
    </header>
@endsection

@section('content')
    {{-- the admin detail: every private field (contact_phone, admin_note)
        and the N §7 stats block keep their E/N contracts --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))<p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>@endif
        @if (session('error'))<p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>@endif

        <div class="mt-4 rounded-2xl bg-paper px-4 shadow-card">
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.column_title') }}</span>
                <span class="text-[12.5px] font-medium">{{ $ad->title ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.user_id') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->user_id }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.column_price') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->price ?? '—' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('ads.field.brand') }} / {{ __('ads.field.model') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->brand_id }} / {{ $ad->model_id }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('ads.field.year') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->year }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('ads.field.mileage') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->mileage }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.private_phone') }}</span>
                <span class="text-[12.5px] font-medium tnum">{{ $ad->contact_phone }}</span>
            </div>
            <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                <span class="text-[12.5px] text-sub">{{ __('admin.ads.admin_note') }}</span>
                <span class="text-[12.5px] font-medium">{{ $ad->admin_note ?? '—' }}</span>
            </div>
            <div class="py-2.5">
                <span class="block text-[12.5px] text-sub">{{ __('ads.field.description') }}</span>
                <span class="mt-1 block text-[12.5px] leading-6">{{ $ad->description }}</span>
            </div>
        </div>

        @if ($canEdit)
            <a href="{{ route('admin.ads.edit', $ad->id) }}" data-haptic="6"
               class="mt-3 grid h-[42px] w-full place-items-center rounded-full bg-brand text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                {{ __('admin.ads.action_edit') }}
            </a>
        @endif

        @if ($canSuspend && $ad->status === \App\Modules\Ads\Models\Ad::STATUS_ACTIVE)
            <form method="POST" action="{{ route('admin.ads.suspend', $ad->id) }}" class="mt-3 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                @csrf
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.reason_public_label') }}</p>
                    <x-input2 name="reason_public" type="text" required/>
                </div>
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.reason_internal_label') }}</p>
                    <x-input2 name="reason" type="text"/>
                </div>
                <div class="py-[9px]">
                    <x-btn type="submit" size="md" class="w-full">{{ __('admin.ads.action_suspend') }}</x-btn>
                </div>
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

        @if (isset($stats))
            {{-- N §7 (N-T26): the read-only stats block for ads.view holders --}}
            <x-section-title class="mt-6" :title="__('stats.admin_title')"/>
            <div class="rounded-2xl bg-paper px-4 shadow-card">
                <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                    <span class="text-[12.5px] text-sub">{{ __('admin.ads.show_in_results') }}</span>
                    <span class="text-[13.5px] font-bold tnum">{{ $stats['impressions'] }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 border-b border-line/60 py-2.5">
                    <span class="text-[12.5px] text-sub">{{ __('admin.ads.views') }}</span>
                    <span class="text-[13.5px] font-bold tnum">{{ $stats['views'] }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="text-[12.5px] text-sub">{{ __('admin.ads.view_phone') }}</span>
                    <span class="text-[13.5px] font-bold tnum">{{ $stats['phone_reveals'] }}</span>
                </div>
            </div>
        @endif
    </div>
@endsection
