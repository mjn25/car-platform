@props(['active' => false, 'tone' => 'ink', 'removable' => false])

{{-- §9 Chip — haptic(5); active tone ink (black pill) or soft (field bg);
    the removable state gets the small white x on a cream/25 disc. --}}
<button {{ $attributes->merge(['type' => 'button', 'data-haptic' => '5', 'aria-pressed' => $active ? 'true' : 'false']) }}
        class="inline-flex h-8 shrink-0 items-center gap-1 rounded-full border px-3 text-[12px] font-medium transition-colors active:scale-[0.97]
               {{ $active
                   ? ($tone === 'soft' ? 'border-transparent bg-field text-ink' : 'border-ink bg-ink text-cream')
                   : 'border-line bg-paper text-sub' }}">
    {{ $slot }}
    @if ($removable && $active)
        <span class="grid size-4 place-items-center rounded-full bg-cream/25">
            <x-icon name="XClose" class="size-2.5 text-white"/>
        </span>
    @endif
</button>
