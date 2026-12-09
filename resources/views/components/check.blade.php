@props(['name' => null, 'value' => '1', 'checked' => false, 'disabled' => false, 'sub' => null])

{{-- §9 Check — the green checkbox row: green border + green-soft fill on the
    box, black label text stays black; the tick pops (spring 500/22 → CSS). --}}
<label {{ $attributes->merge(['class' => 'group flex min-h-12 items-center gap-3 rounded-xl px-2 transition-colors active:bg-field']) }}>
    <input @if ($name) name="{{ $name }}" @endif type="checkbox" value="{{ $value }}"
           @checked($checked) @disabled($disabled) class="sr-only" data-haptic="6">
    <span class="grid size-6 shrink-0 place-items-center rounded-[7px] border-2 border-line bg-paper transition-colors group-has-[:checked]:border-green group-has-[:checked]:bg-green group-has-[:checked]:text-on-green">
        <x-icon name="XCheck" class="size-4 scale-50 opacity-0 transition-all duration-200 group-has-[:checked]:scale-100 group-has-[:checked]:opacity-100"
                strokeWidth="2.25"/>
    </span>
    <span class="min-w-0 flex-1">
        <span class="block truncate text-[13.5px] leading-6 text-ink">{{ $slot }}</span>
        @if ($sub)
            <span class="block truncate text-[12px] text-dim">{{ $sub }}</span>
        @endif
    </span>
</label>
