@props(['title', 'backUrl' => null, 'backLabel' => null, 'compact' => false])

{{-- §11 Sub-page header — sticky, cream/95 + blur, h-[49px] (compact h-12
    for wizard/reorder), back button (field circle, ArrowRight = back in
    RTL), 17px bold title; trailing actions via the slot. --}}
<header {{ $attributes->merge(['class' => 'sticky top-0 z-30 flex items-center border-b border-line bg-cream/95 px-4 backdrop-blur '.($compact ? 'h-12' : 'h-[49px]')]) }}>
    @if ($backUrl)
        <a href="{{ $backUrl }}" data-haptic="6" @if ($backLabel) aria-label="{{ $backLabel }}" @endif
           class="grid size-9 shrink-0 place-items-center rounded-full bg-field text-ink active:scale-95">
            <x-icon name="ArrowRight" class="size-5"/>
        </a>
    @endif
    <h1 class="truncate text-[17px] font-bold {{ $backUrl ? 'ms-2' : '' }}">{{ $title }}</h1>
    <div class="ms-auto flex items-center gap-1.5">
        @isset($slot)
            {{ $slot }}
        @endisset
    </div>
</header>
