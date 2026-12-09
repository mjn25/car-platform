@extends('layouts.app')

@section('title', __('panel.home_title').' — '.__('public.home_title'))

@section('content')
    @php
        use App\Modules\Core\Support\Numbers\FaDigits as F;
        $tabs = [
            'active' => ['label' => __('panel.tabs.active'), 'count' => $counts['active'], 'tone' => 'ok'],
            'pending' => ['label' => __('panel.tabs.pending'), 'count' => $counts['pending_review'], 'tone' => 'warn'],
            'rejected' => ['label' => __('panel.tabs.rejected'), 'count' => $counts['rejected'], 'tone' => 'ink'],
            'draft' => ['label' => __('panel.tabs.draft'), 'count' => $counts['draft'], 'tone' => 'dim'],
            'archive' => ['label' => __('panel.tabs.archive'), 'count' => $counts['expired'] + $counts['sold'] + $counts['deleted'] + $counts['suspended'], 'tone' => 'dim'],
        ];
    @endphp
    <x-app-bar/>

    <div class="page-enter px-4 py-4">
        <h1 class="mb-4 text-[17px] font-bold">{{ __('panel.home_title') }}</h1>

        {{-- §24 — the status cards (click = filter the list) --}}
        <div class="grid grid-cols-4 gap-2">
            @foreach ($tabs as $key => $tab)
                <x-stat-card :label="$tab['label']" :value="F::plain($tab['count'])" :tone="$tab['tone']"
                             :href="route('panel.ads.index', ['tab' => $key])"/>
            @endforeach
        </div>

        {{-- §23 — the shortcut rows --}}
        <div class="mt-4 overflow-hidden rounded-card bg-paper shadow-card">
            <x-menu-row icon="MoreHorizontal" :label="__('panel.messages')" :href="route('panel.messages')" :badge="$unreadMessages"/>
            <x-menu-row icon="Copy" :label="__('panel.orders')" :href="route('panel.orders')"/>
            <x-menu-row icon="XUser" :label="__('panel.profile')" :href="route('account.profile.form')"/>
        </div>

        <x-prozone-footer/>
    </div>

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('panel.home'), 'active' => true],
        ['icon' => 'CarFront', 'label' => __('panel.ads_table'), 'url' => route('panel.ads.index')],
        ['icon' => 'MoreHorizontal', 'label' => __('panel.messages'), 'url' => route('panel.messages'), 'badge' => $unreadMessages],
    ]"/>
@endsection
