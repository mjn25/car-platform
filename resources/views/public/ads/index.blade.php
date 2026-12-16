@extends('layouts.app')

@section('title', __('public.ads_title').' — '.__('public.home_title'))

@section('content')
    @php
        $current = request()->query();
        $filterLabels = [
            'brand' => __('public.filter_brand'),
            'condition' => __('public.row_condition'),
            'price_min' => __('public.filter_from').' ('.__('public.filter_price').')',
            'price_max' => __('public.filter_to').' ('.__('public.filter_price').')',
            'search' => __('public.home_search_ph'),
        ];
        $accountUrl = auth()->check() ? route('panel.home') : route('login');
    @endphp

    <x-page-header :title="__('public.ads_title')" backUrl="{{ route('welcome') }}"/>

    {{-- the active-filter chips (each removes its own key from the query) --}}
    @if (array_filter($current, static fn ($value): bool => $value !== null && $value !== ''))
        <div class="no-scrollbar flex gap-1.5 overflow-x-auto px-4 pt-3">
            @foreach ($filterLabels as $key => $label)
                @if (isset($current[$key]) && $current[$key] !== '')
                    <x-chip :active="true" :removable="true"
                            href="{{ route('ads.index', array_diff_key($current, [$key => null])) }}">
                        {{ $label }}
                    </x-chip>
                @endif
            @endforeach
        </div>
    @endif

    <div class="page-enter px-4 pb-5 pt-3 dark:bg-white/[0.10]">
        <form method="GET" action="{{ route('ads.index') }}"
              class="mb-3 flex items-center gap-2 rounded-2xl bg-paper p-2 shadow-card ring-1 ring-line">
            @foreach (array_diff_key($current, ['search' => null]) as $keepKey => $keepValue)
                @if ($keepValue !== null && $keepValue !== '')
                    <input type="hidden" name="{{ $keepKey }}" value="{{ $keepValue }}">
                @endif
            @endforeach
            <x-icon name="XSearch" class="size-4 shrink-0 text-dim" strokeWidth="1.75"/>
            <input type="search" name="search" value="{{ $current['search'] ?? '' }}"
                   placeholder="{{ __('public.home_search_ph') }}"
                   class="h-9 min-w-0 flex-1 bg-transparent px-1 text-[13px] text-ink outline-none placeholder:text-dim"/>
            <button type="submit" data-haptic="6"
                    class="h-9 shrink-0 rounded-xl bg-brand px-4 text-[12.5px] font-bold text-onbrand active:bg-brand-pressed">
                {{ __('public.home_search_btn') }}
            </button>
        </form>

        <div class="mb-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <button type="button" data-sheet-open="filter-ads" data-haptic="5"
                        class="flex h-8 items-center gap-1.5 rounded-full border border-line bg-paper px-3 text-[12px] font-medium text-ink active:bg-field">
                    <x-icon name="SlidersHorizontal" class="size-4" strokeWidth="1.75"/>
                    {{ __('public.filter') }}
                </button>
            </div>
            <span class="text-[12px] text-dim tnum">{{ __('public.count_ads', ['n' => \App\Modules\Core\Support\Numbers\FaDigits::plain($ads->total())]) }}</span>
        </div>

        @if (count($cards) > 0)
            <div class="grid grid-cols-2 gap-x-2 gap-y-3 sm:gap-x-3 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($cards as $card)
                    <x-car-card :href="route('ads.show', ['publicId' => $card['id'].'-'.$card['slug']])"
                                :thumb="$card['thumb']" :title="$card['title']" :brandLatin="$card['brand_latin']"
                                :meta="\App\Modules\Ads\Support\AdCardResource::meta($card)"
                                :priceType="$card['price_type']" :price="$card['price']"
                                :badges="\App\Modules\Ads\Support\AdCardResource::badges($card)"/>
                @endforeach
            </div>
        @else
            <div class="py-14 text-center">
                <x-icon name="CarFront" class="mx-auto size-14 text-dim" strokeWidth="1.2"/>
                <h3 class="mt-3 text-[15px] font-bold">{{ __('public.empty_title') }}</h3>
                <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-dim">{{ __('public.empty_sub') }}</p>
            </div>
        @endif

        <div class="mt-4">
            {{ $ads->links() }}
        </div>
    </div>

    @include('public._filter-sheet', ['sheetId' => 'filter-ads', 'brands' => $brands, 'filters' => $current])

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('welcome'), 'active' => request()->routeIs('welcome')],
        ['icon' => 'Newspaper', 'label' => __('blog.public.nav'), 'url' => route('blog.index')],
        ['icon' => 'XUser', 'label' => __('public.account'), 'url' => $accountUrl],
    ]"/>

    @include('public._beacon', ['ids' => collect($cards)->pluck('id')->take(30)->values()->all()])
@endsection
