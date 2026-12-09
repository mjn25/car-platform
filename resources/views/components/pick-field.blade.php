@props(['label', 'value' => null, 'sheetId', 'empty' => null, 'swatch' => null])

{{-- §21 PickValue — the wizard's field row: the 42px bordered value
    holder that opens a bottom sheet; haptic 5 on the touch. --}}
<button type="button" data-sheet-open="{{ $sheetId }}" data-haptic="5"
        {{ $attributes->merge(['class' => 'flex min-h-[42px] w-full items-center gap-2.5 rounded-md2 border border-line bg-transparent px-3.5 text-start']) }}>
    @if ($swatch)
        <span class="size-5 shrink-0 rounded-full border border-line" style="background: {{ $swatch }}"></span>
    @endif
    <span class="flex-1 truncate text-[13.5px] {{ $value === null || $value === '' ? 'text-sub' : 'font-semibold text-ink tnum' }}">
        {{ $value !== null && $value !== '' ? $value : $empty }}
    </span>
    <x-icon name="XChevronDown" class="size-5 shrink-0 {{ $value === null || $value === '' ? 'text-sub' : 'text-ink' }}"/>
</button>
