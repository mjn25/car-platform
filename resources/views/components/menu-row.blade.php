@props(['label', 'icon', 'href', 'badge' => 0])

{{-- §23 MenuRow — the account/panel shortcut row with the reserved chevron. --}}
<a href="{{ $href }}" data-haptic="5"
   {{ $attributes->merge(['class' => 'flex min-h-14 items-center gap-3 border-b border-line/60 px-4 last:border-b-0 active:bg-field']) }}>
    <x-icon :name="$icon" class="size-5 shrink-0 text-sub"/>
    <span class="flex-1 truncate text-[13.5px] font-medium">{{ $label }}</span>
    @if ($badge > 0)
        <span class="min-w-[16px] rounded-full bg-red px-1 text-center text-[10px] font-bold leading-4 text-white tnum">{{ $badge }}</span>
    @endif
    <x-icon name="ChevronLeft" class="size-4 shrink-0 text-dim"/>
</a>
