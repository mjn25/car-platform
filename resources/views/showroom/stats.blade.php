@extends('layouts.app')

@section('title', __('stats.showroom_title').' — '.__('public.home_title'))

@section('content')
    @php
        use App\Modules\Core\Support\Numbers\FaDigits as F;
    @endphp
    <x-page-header :title="__('stats.showroom_title')" backUrl="{{ route('showroom.home') }}"/>

    <div class="page-enter px-4 pb-5 pt-3">
        {{-- §24 — six cards: the two windows side by side --}}
        <div class="grid grid-cols-3 gap-2">
            <x-stat-card :label="__('stats.card_impressions').' (7)'":value="F::plain((int) $days7['impressions'])"/>
            <x-stat-card :label="__('stats.card_views').' (7)'" :value="F::plain((int) $days7['views'])"/>
            <x-stat-card :label="__('stats.card_phone').' (7)'" :value="F::plain((int) $days7['phone_reveals'])"/>
            <x-stat-card :label="__('stats.card_impressions').' (30)'" :value="F::plain((int) $days30['impressions'])"/>
            <x-stat-card :label="__('stats.card_views').' (30)'" :value="F::plain((int) $days30['views'])"/>
            <x-stat-card :label="__('stats.card_phone').' (30)'" :value="F::plain((int) $days30['phone_reveals'])"/>
        </div>

        <div class="mt-4 flex">
            <a href="{{ route('showroom.stats.export') }}" data-haptic="6"
               class="flex h-[42px] flex-1 items-center justify-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('stats.csv_export') }}
            </a>
        </div>

        {{-- §23 — the top ads as rows instead of a bare table --}}
        <h2 class="mb-2 mt-5 text-[15px] font-bold">{{ __('stats.day') }}</h2>
        @if (count($top) > 0)
            <div class="space-y-2">
                @foreach ($top as $row)
                    <div class="rounded-card bg-paper p-3 shadow-card">
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-[13px] font-bold">{{ $row[1] }}</span>
                            <span class="shrink-0 text-[11px] text-dim tnum">{{ __('stats.day') }}: {{ F::plain($row[2]) }}</span>
                        </div>
                        <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                            <div><div class="text-[14px] font-bold tnum">{{ F::plain((int) $row[3]) }}</div><div class="text-[10px] text-dim">{{ __('stats.card_impressions') }}</div></div>
                            <div><div class="text-[14px] font-bold tnum">{{ F::plain((int) $row[4]) }}</div><div class="text-[10px] text-dim">{{ __('stats.card_views') }}</div></div>
                            <div><div class="text-[14px] font-bold tnum">{{ F::plain((int) $row[5]) }}</div><div class="text-[10px] text-dim">{{ __('stats.card_phone') }}</div></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-10 text-center text-[13px] text-dim">{{ __('stats.empty_data') }}</div>
        @endif

        <p class="mt-4 text-[11.5px] leading-6 text-dim">{{ __('stats.showroom_note') }}</p>
        <x-prozone-footer/>
    </div>

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('showroom.home')],
        ['icon' => 'CarFront', 'label' => __('panel.ads_table'), 'url' => route('showroom.ads.index')],
        ['icon' => 'Zap', 'label' => __('stats.showroom_title'), 'url' => route('showroom.stats'), 'active' => request()->routeIs('showroom.stats')],
    ]"/>
@endsection
