@extends('layouts.app')

@section('title', __('panel.showroom_title').' — '.__('public.home_title'))

@section('content')
    @php
        use App\Modules\Core\Support\Numbers\FaDigits as F;
    @endphp
    <x-app-bar/>

    <div class="page-enter px-4 py-4">
        <h1 class="mb-4 text-[17px] font-bold">{{ __('panel.showroom_title') }}</h1>

        @if ($expiringSoon > 0)
            <div class="mb-4 rounded-2xl bg-warn-soft p-3 text-[13px] leading-6 text-ink">
                {{ __('panel.expiring_warn', ['n' => F::plain($expiringSoon), 'days' => F::plain($warningDays)]) }}
            </div>
        @endif

        {{-- §24 — the four dashboard cards; the ceiling card carries the progress bar --}}
        <div class="grid grid-cols-2 gap-2">
            <div class="flex flex-col items-center rounded-2xl bg-paper p-3 text-center shadow-card border border-ink/40">
                <span class="text-[20px] font-bold tnum text-ok">{{ F::format($active) }} {{ __('panel.of') }} {{ F::format($ceiling) }}</span>
                <span class="mt-1 text-[11px] text-sub">{{ __('panel.sh_active') }}</span>
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-line">
                    <div class="h-full rounded-full bg-green" style="width: {{ min(100, (int) ($active * 100 / max(1, $ceiling))) }}%"></div>
                </div>
            </div>
            <x-stat-card :label="__('panel.sh_today')" :value="F::plain($submittedToday)" :tone="'ok'"/>
            <x-stat-card :label="__('panel.sh_pending')" :value="F::plain($pending)" :tone="'warn'"
                         :href="route('showroom.ads.index', ['tab' => 'current'])"/>
            <x-stat-card :label="__('panel.sh_rejected')" :value="F::plain($rejected)" :tone="'ink'"
                         :href="route('showroom.ads.index', ['tab' => 'current'])"/>
        </div>

        {{-- §23 — the shortcut rows --}}
        <div class="mt-4 overflow-hidden rounded-card bg-paper shadow-card">
            <x-menu-row icon="CarFront" :label="__('panel.ads_table')" :href="route('showroom.ads.index')"/>
            <x-menu-row icon="Plus" :label="__('panel.create_ad')" :href="route('showroom.ads.create')"/>
            <x-menu-row icon="Copy" :label="__('panel.plans')" :href="route('showroom.plans')"/>
            <x-menu-row icon="MoreHorizontal" :label="__('panel.messages')" :href="route('showroom.messages')" :badge="$unreadMessages"/>
            <x-menu-row icon="XUser" :label="__('panel.profile')" :href="route('showroom.profile')"/>
        </div>

        <x-prozone-footer/>
    </div>

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('showroom.home'), 'active' => true],
        ['icon' => 'CarFront', 'label' => __('panel.ads_table'), 'url' => route('showroom.ads.index')],
        ['icon' => 'Plus', 'label' => __('panel.create_ad'), 'url' => route('showroom.ads.create')],
        ['icon' => 'MoreHorizontal', 'label' => __('panel.messages'), 'url' => route('showroom.messages'), 'badge' => $unreadMessages],
    ]"/>
@endsection
