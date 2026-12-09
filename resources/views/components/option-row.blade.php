@props(['name', 'value', 'label', 'selected' => false, 'sub' => null])

{{-- §21 OptionRow — the single-select sheet row: the filled brand circle
    with the white check when selected, the outlined circle otherwise.
    The input is the peer; the circle span follows it. --}}
<label {{ $attributes->merge(['class' => 'flex min-h-12 cursor-pointer items-center gap-3 rounded-xl px-3.5 text-[14px] '
        .($selected ? 'bg-field font-medium text-ink' : 'text-ink')]) }}>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($selected) class="peer sr-only">
    <span class="grid size-5 shrink-0 place-items-center rounded-full border border-line text-transparent transition-colors
                 peer-checked:border-brand peer-checked:bg-brand peer-checked:text-white">
        <x-icon name="Check" class="size-3" strokeWidth="3"/>
    </span>
    <span class="flex-1 truncate">{{ $label }}</span>
    @if ($sub)
        <span class="text-[11px] text-dim tnum">{{ $sub }}</span>
    @endif
</label>
