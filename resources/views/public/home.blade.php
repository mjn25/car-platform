@extends('layouts.app')

@section('title', __('public.home_title').' — '.__('public.home_slogan'))

@section('content')
    <x-app-bar/>

    {{-- US-ADM-03 — the owner wireframe (TV-1 + the Gemini sample): the
        centered hero with the big car-title search box, then the SIX car
        category tiles, then the latest ads grid. Every contract (counts,
        cards, beacon, navbar) stays byte-compatible. --}}
    <div class="page-enter"
         style="background: linear-gradient(to bottom, color-mix(in srgb, var(--color-soft) 70%, transparent) 0%, color-mix(in srgb, var(--color-soft) 70%, transparent) 25%, transparent 50%);">

        {{-- the hero: logo, title, slogan, the search box --}}
        <div class="mx-auto flex max-w-3xl flex-col items-center px-4 pt-8 text-center lg:pt-14">
            <span class="grid size-[64px] place-items-center rounded-3xl bg-paper shadow-card ring-1 ring-line">
                <x-icon name="CarFront" class="size-7 text-ink" strokeWidth="1.5"/>
            </span>
            <h1 class="mt-4 text-[22px] font-extrabold leading-9 lg:text-[28px] lg:leading-[44px]">{{ __('public.home_title') }}</h1>
            <p class="mt-1 text-[13px] leading-6 text-dim lg:text-[15px]">{{ __('public.home_slogan') }}</p>

            <form method="GET" action="{{ route('ads.index') }}"
                  class="mt-6 w-full rounded-[22px] bg-paper p-3 shadow-card ring-1 ring-line lg:mt-8">
                <div class="flex items-center gap-2">
                    <x-icon name="XSearch" class="size-5 shrink-0 text-dim" strokeWidth="1.75"/>
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="{{ __('public.home_search_ph') }}"
                           class="h-11 min-w-0 flex-1 bg-transparent px-1 text-[14px] text-ink outline-none placeholder:text-dim"/>
                    <button type="submit" data-haptic="6"
                            class="h-11 shrink-0 rounded-2xl bg-brand px-5 text-[13.5px] font-bold text-onbrand active:bg-brand-pressed">
                        {{ __('public.home_search_btn') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- the six car categories (TV-1: ۶ دسته‌بندی خودرو) --}}
        <div class="mx-auto max-w-5xl px-4 pt-8 lg:pt-12">
            <h2 class="mb-3 text-center text-[15px] font-bold lg:text-[17px]">{{ __('public.home_categories') }}</h2>
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6 lg:gap-3">
                @foreach ($categories as $index => $category)
                    <a href="{{ route('ads.index', ['brand' => $category->slug]) }}" data-haptic="6"
                       class="group relative flex h-[110px] flex-col justify-end overflow-hidden rounded-2xl p-3 text-right ring-1 ring-line transition-transform active:scale-[0.97] lg:h-[150px]"
                       style="background: linear-gradient(160deg, hsl({{ ($index * 47) % 360 }} 32% 92%) 0%, hsl({{ ($index * 47 + 40) % 360 }} 28% 84%) 100%);">
                        <x-icon name="CarFront" class="absolute left-3 top-3 size-6 text-ink/50 transition-transform group-active:scale-95" strokeWidth="1.5"/>
                        <span class="text-[14px] font-bold text-ink lg:text-[15.5px]">{{ $category->name_fa }}</span>
                        <span class="text-[11px] text-ink/60">{{ $category->name_en }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- the condition toggle + the filter button (the server-side GET chips) --}}
        <div class="mx-auto max-w-5xl px-4 pt-8">
            <div class="flex gap-2">
                <x-seg name="condition" class="flex-1" :selected="($filters['condition'] ?? '') ?: 'all'" :options="[
                    ['value' => 'all', 'label' => __('public.chip_all'), 'url' => route('welcome', array_diff_key(request()->query(), ['condition' => null, 'brand' => null]))],
                    ['value' => 'zero', 'label' => __('public.chip_zero').' ('.App\Modules\Core\Support\Numbers\FaDigits::plain($counts['zero']).')', 'url' => request()->fullUrlWithQuery(['condition' => 'zero'])],
                    ['value' => 'used', 'label' => __('public.chip_used').' ('.App\Modules\Core\Support\Numbers\FaDigits::plain($counts['used']).')', 'url' => request()->fullUrlWithQuery(['condition' => 'used'])],
                ]"/>
                <button type="button" data-sheet-open="filter-home" data-haptic="5"
                        class="flex h-[38px] shrink-0 items-center gap-1.5 rounded-full border border-line bg-paper px-3.5 text-[12.5px] font-medium text-ink active:bg-field">
                    <x-icon name="SlidersHorizontal" class="size-[17px]" strokeWidth="1.75"/>
                    {{ __('public.filter') }}
                    @if ($activeFilters > 0)
                        <span class="min-w-[18px] rounded-full bg-red px-1 text-center text-[10.5px] font-bold leading-[18px] text-white tnum">{{ App\Modules\Core\Support\Numbers\FaDigits::plain($activeFilters) }}</span>
                    @endif
                </button>
            </div>

            {{-- the brand chips row (GET links) --}}
            <div class="no-scrollbar flex gap-1.5 overflow-x-auto py-2">
                @foreach ($brands as $brand)
                    <x-brand-chip :active="($filters['brand'] ?? '') === $brand->slug"
                                  :href="request()->fullUrlWithQuery(['brand' => $brand->slug])">
                        {{ $brand->name_fa }}
                    </x-brand-chip>
                @endforeach
            </div>
        </div>
        <div class="h-px bg-line/60"></div>

        {{-- the ad grid + the empty state --}}
        <div class="mx-auto max-w-5xl px-4 pb-5 pt-3 dark:bg-white/[0.10]">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-[15px] font-bold lg:text-[17px]">{{ __('public.sections_latest') }}</h2>
                <span class="text-[12px] text-dim tnum">{{ __('public.count_ads', ['n' => App\Modules\Core\Support\Numbers\FaDigits::plain($counts['all'])]) }}</span>
            </div>
            @if (count($cards) > 0)
                <div class="grid grid-cols-2 gap-x-2 gap-y-3 sm:gap-x-3 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($cards as $card)
                        <x-car-card :href="route('ads.show', ['publicId' => $card['id'].'-'.$card['slug']])"
                                    :thumb="$card['thumb']" :title="$card['title']" :brandLatin="$card['brand_latin']"
                                    :meta="App\Modules\Ads\Support\AdCardResource::meta($card)"
                                    :priceType="$card['price_type']" :price="$card['price']"
                                    :badges="App\Modules\Ads\Support\AdCardResource::badges($card)"/>
                    @endforeach
                </div>
            @else
                <div class="py-14 text-center">
                    <x-icon name="CarFront" class="mx-auto size-14 text-dim" strokeWidth="1.2"/>
                    <h3 class="mt-3 text-[15px] font-bold">{{ __('public.empty_title') }}</h3>
                    <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-dim">{{ __('public.empty_sub') }}</p>
                    <a href="{{ route('ads.index') }}"
                       class="mt-4 inline-flex h-10 items-center rounded-full border border-line bg-paper px-5 text-[13px] font-bold text-ink active:bg-field">
                        {{ __('public.empty_reset') }}
                    </a>
                </div>
            @endif

            <a href="{{ route('ads.index') }}" data-haptic="6"
               class="mt-4 flex h-[42px] w-full items-center justify-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field lg:max-w-xs lg:justify-self-center">
                {{ __('public.more_ads') }}
            </a>
        </div>
    </div>

    @include('public._filter-sheet', ['sheetId' => 'filter-home', 'brands' => $brands, 'filters' => $filters])

    {{-- §10 — the navbar; the blog joins the home and the account. --}}
    <div class="h-[68px]"></div>
    @auth
        <x-navbar :items="[
            ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('welcome'), 'active' => true],
            ['icon' => 'Newspaper', 'label' => __('blog.public.nav'), 'url' => route('blog.index')],
            ['icon' => 'XUser', 'label' => __('public.account'), 'url' => route('panel.home')],
        ]"/>
    @else
        <x-navbar :items="[
            ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('welcome'), 'active' => true],
            ['icon' => 'Newspaper', 'label' => __('blog.public.nav'), 'url' => route('blog.index')],
            ['icon' => 'XUser', 'label' => __('public.account'), 'url' => route('login')],
        ]"/>
    @endauth

    @include('public._beacon', ['ids' => collect($cards)->pluck('id')->take(30)->values()->all()])
@endsection
