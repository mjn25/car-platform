@props(['href', 'thumb' => null, 'title', 'brandLatin' => null, 'meta' => null,
    'priceType' => 'fixed', 'price' => null, 'badges' => [], 'inactive' => false])

{{-- §13 CarCard (grid): the whole card is one link (haptic 4); badges sit
    over the photo; the text block is brand-latin, model title, server-rendered
    meta (year · zero|km · relative time) and the compact price block. --}}
<a href="{{ $href }}" data-haptic="4"
   {{ $attributes->merge(['class' => 'page-enter block cursor-pointer overflow-hidden rounded-card bg-paper shadow-card transition-opacity '.($inactive ? 'opacity-75' : '')]) }}>
    <div class="relative">
        <x-car-img :src="$thumb" :alt="$title"/>
        @if (count($badges) > 0)
            <div class="absolute inset-x-2 top-2 flex justify-end gap-1.5">
                @foreach ($badges as $badge)
                    <x-bdg tone="{{ $badge['tone'] }}">{{ $badge['label'] }}</x-bdg>
                @endforeach
            </div>
        @endif
    </div>
    <div class="p-3">
        @if ($brandLatin)
            <div class="truncate text-[11px] font-semibold text-dim bdi">{{ $brandLatin }}</div>
        @endif
        <h3 class="mt-px truncate text-[13px] font-semibold leading-6">{{ $title }}</h3>
        @if ($meta)
            <div class="mt-0.5 truncate text-[11px] text-dim tnum">{{ $meta }}</div>
        @endif
        <div class="mt-1">
            <x-price mode="compact" :type="$priceType" :price="$price"/>
        </div>
    </div>
</a>
