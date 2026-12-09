@props(['label', 'value' => null, 'boxed' => false, 'active' => false])

{{-- §9 PickRow — the bottom-sheet opener row: fixed-width muted label,
    tnum value (bold ink when chosen, dim when empty), ChevronDown.
    boxed=true wraps it in a md2 box; active darkens the border/chevron. --}}
<button {{ $attributes->merge(['type' => 'button', 'data-haptic' => '5',
    'class' => 'flex min-h-12 items-center gap-3 px-4 py-2 text-start transition-colors active:bg-field '
        .($boxed ? 'rounded-md2 border bg-paper '.($active ? 'border-ink/50' : 'border-line') : '')]) }}>
    <span class="w-20 shrink-0 text-[12.5px] font-medium text-sub">{{ $label }}</span>
    <span class="flex-1 truncate text-[14px] tnum {{ $value !== null && $value !== '' ? 'font-bold text-ink' : 'text-dim' }}">
        @if ($value !== null && $value !== '')
            {{ $value }}
        @else
            {{ $slot }}
        @endif
    </span>
    <x-icon name="XChevronDown" class="size-5 shrink-0 {{ $active ? 'text-ink' : 'text-sub' }}"/>
</button>
