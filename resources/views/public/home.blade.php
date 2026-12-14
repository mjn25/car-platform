@extends('layouts.app')

@section('title', __('public.home_title').' — '.__('public.home_slogan'))

@section('content')
    <x-app-bar/>

    {{-- §12 — the profile band gradient with the identity card (the platform
        itself on the marketplace home; the showroom variant with ProfileBg
        colors, the fab and the verified mark lands with the showroom step). --}}
    <div class="page-enter"
         style="background: linear-gradient(to bottom, color-mix(in srgb, var(--color-soft) 70%, transparent) 0%, color-mix(in srgb, var(--color-soft) 70%, transparent) 25%, transparent 50%);">
        <div class="px-4 pt-4">
            <div class="flex items-center gap-3 rounded-2xl px-3 py-3 active:opacity-80">
                <span data-shrink="size-[84px]|size-14"
                      class="grid size-[84px] shrink-0 place-items-center rounded-full bg-field ring-1 ring-line transition-all">
                    <x-icon name="CarFront" class="size-6 text-dim" strokeWidth="1.5"/>
                </span>
                <div class="min-w-0 flex-1">
                    <h1 class="text-[17px] font-bold leading-7">{{ __('public.home_title') }}</h1>
                    <p class="mt-0.5 text-[11.875px] leading-[19px]"
                       style="color: color-mix(in srgb, var(--color-dim) 72%, var(--color-ink) 28%);">{{ __('public.home_slogan') }}</p>
                    <p class="mt-0.5 line-clamp-2 text-[11.5px] leading-[18.4px] text-dim">{{ __('public.home_desc') }}</p>
                </div>
            </div>
        </div>

        {{-- §12 — the control row: the condition Seg (GET links) + the filter
            button with the active-count badge. The open search and the search
            button land with the server-side query support (registered deviation). --}}
        <div class="flex gap-2 px-4 pt-2.5">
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

        {{-- §12 — the brand chips row (GET links) + the hairline divider. --}}
        <div class="no-scrollbar flex gap-1.5 overflow-x-auto px-4 py-2">
            @foreach ($brands as $brand)
                <x-brand-chip :active="($filters['brand'] ?? '') === $brand->slug"
                              :href="request()->fullUrlWithQuery(['brand' => $brand->slug])">
                    {{ $brand->name_fa }}
                </x-brand-chip>
            @endforeach
        </div>
        <div class="h-px bg-line/60"></div>

        {{-- §12 — the ad grid + the empty state. --}}
        <div class="px-4 pb-5 pt-3 dark:bg-white/[0.10]">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-[15px] font-bold">{{ __('public.sections_latest') }}</h2>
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
               class="mt-4 flex h-[42px] w-full items-center justify-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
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
