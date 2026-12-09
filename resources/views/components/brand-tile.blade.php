@props(['name', 'value', 'label', 'selected' => false])

{{-- §20 BrandTile — the 4-col brand grid of the filter/brand sheets.
    BrandMark lands in phase 2; for now the initial-letter avatar. --}}
<label {{ $attributes->merge(['class' => 'flex aspect-square cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border px-1 text-center transition-colors '
        .($selected ? 'border-ink bg-soft text-ink' : 'border-line/90 bg-paper')]) }}>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($selected) class="sr-only">
    <span class="grid size-7 place-items-center rounded-full bg-field text-[11px] font-bold text-sub">{{ mb_substr($label, 0, 1) }}</span>
    <span class="text-[12px] {{ $selected ? 'font-bold' : 'font-medium' }}">{{ $label }}</span>
</label>
