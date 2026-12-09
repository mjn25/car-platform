@extends('layouts.app')

@section('title', __('stats.ad_title', ['title' => $ad->title]))

@section('content')
    @php
        use App\Modules\Core\Support\Numbers\FaDigits as F;
        use App\Modules\Core\Support\TehranClock;
        $periods = [
            ['value' => 'today', 'label' => __('stats.period_today')],
            ['value' => '7', 'label' => __('stats.period_7')],
            ['value' => '30', 'label' => __('stats.period_30')],
            ['value' => 'all', 'label' => __('stats.period_all')],
        ];
    @endphp
    <x-page-header :title="__('stats.ad_title', ['title' => $ad->title])"
                   backUrl="{{ url(auth()->user()->type === 'personal' ? '/panel/ads' : '/showroom/ads') }}"/>

    <div class="page-enter px-4 pb-5 pt-3">
        @if ($noStatsYet)
            {{-- US-N-01: an ad that was never published has no stats yet --}}
            <div class="py-14 text-center">
                <x-icon name="Zap" class="mx-auto size-14 text-dim" strokeWidth="1.2"/>
                <p class="mt-3 text-[14px] text-dim">{{ __('stats.no_stats_yet') }}</p>
            </div>
        @else
            <x-seg name="period" class="mb-4" :selected="$period" :options="collect($periods)->map(fn ($p) => $p + ['url' => request()->fullUrlWithQuery(['period' => $p['value']])])->all()"/>

            <div class="grid grid-cols-3 gap-2">
                <x-stat-card :label="__('stats.card_impressions')" :value="F::plain((int) $totals['impressions'])"/>
                <x-stat-card :label="__('stats.card_views')" :value="F::plain((int) $totals['views'])"/>
                <x-stat-card :label="__('stats.card_phone')" :value="F::plain((int) $totals['phone_reveals'])"/>
                <x-stat-card :label="__('stats.ctr')" :value="$ctr === null ? '—' : F::plain((string) $ctr)"/>
                <x-stat-card :label="__('stats.call_rate')" :value="$callRate === null ? '—' : F::plain((string) $callRate)"/>
            </div>

            <div class="mt-4 rounded-card bg-paper p-4 shadow-card">
                <x-bars-chart :series="$series" class="mb-3"/>
                <p class="text-[11.5px] leading-6 text-dim">
                    {{ __('stats.chart_note', [
                        'from' => TehranClock::toJalali(now('Asia/Tehran')->subDays(count($series) - 1)),
                        'to' => TehranClock::toJalali(now('Asia/Tehran')),
                    ]) }}
                </p>
            </div>
        @endif

        <p class="mt-4 text-[11.5px] leading-6 text-dim">
            {{ __('stats.stats_approximate') }}
            @if ($lastUpdate !== null)
                {{ __('stats.stats_last_update', ['time' => $lastUpdate]) }}
            @endif
        </p>
    </div>

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => auth()->user()->type === 'personal' ? route('panel.home') : route('showroom.home')],
        ['icon' => 'CarFront', 'label' => __('panel.ads_table'), 'url' => auth()->user()->type === 'personal' ? route('panel.ads.index') : route('showroom.ads.index')],
    ]"/>
@endsection
