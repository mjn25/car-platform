@props(['title', 'thumb' => null, 'badge' => null, 'meta' => null,
    'priceType' => null, 'price' => null, 'sub' => null, 'href' => null])

{{-- §24 the panel ad row: 56px square photo, 13.5 bold title, the state
    badge, server meta, the compact price and an actions slot (icon acts). --}}
<article {{ $attributes->merge(['class' => 'rounded-2xl bg-paper p-2.5 shadow-card']) }} data-ad-row>
    <div class="flex gap-3">
        <a href="{{ $href ?? '#' }}" class="w-14 shrink-0 overflow-hidden rounded-xl bg-field" style="aspect-ratio: 1/1;">
            @if ($thumb)
                <img src="{{ $thumb }}" alt="{{ $title }}" loading="lazy" class="size-full object-cover">
            @else
                <span class="grid size-full place-items-center"><x-icon name="CarFront" class="size-6 text-dim" strokeWidth="1.5"/></span>
            @endif
        </a>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <h3 class="truncate text-[13.5px] font-bold">{{ $title }}</h3>
                @if ($badge !== null)
                    <x-bdg :tone="$badge['tone']">{{ $badge['label'] }}</x-bdg>
                @endif
            </div>
            @if ($meta)
                <p class="mt-0.5 truncate text-[11.5px] text-dim tnum">{{ $meta }}</p>
            @endif
            @if ($priceType !== null)
                <div class="mt-0.5"><x-price mode="compact" :type="$priceType" :price="$price"/></div>
            @endif
            @isset($sub)
                <p class="mt-1 text-[11.5px] leading-5 text-sub">{{ $sub }}</p>
            @endisset
        </div>
    </div>
    @isset($actions)
        <div class="mt-2.5 flex flex-wrap items-center gap-2 border-t border-line/60 pt-2.5">
            {{ $actions }}
        </div>
    @endisset
</article>
