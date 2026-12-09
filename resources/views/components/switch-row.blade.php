@props(['name', 'checked' => false, 'sub' => null, 'icon' => null])

{{-- §9 SwitchRow — the wizard/filter switch: the row, the label and the
    track all react to :checked (has-/peer-based, CSS only). The handle
    sits at the inline-start (right in RTL) and travels 20px (w-12 − h-6
    − gaps) on activation — the reference left-0.5 landing. --}}
<label {{ $attributes->merge(['class' => 'group flex min-h-13 items-center gap-3 rounded-md2 border px-3.5 py-2.5 transition-colors has-[:checked]:border-brand/50 has-[:checked]:bg-brand-soft']) }}>
    <input type="checkbox" name="{{ $name }}" @checked($checked) class="sr-only" data-haptic="6">
    @if ($icon)
        <span class="grid size-9 shrink-0 place-items-center rounded-md2 bg-field">
            <x-icon :name="$icon" class="size-5"/>
        </span>
    @endif
    <span class="min-w-0 flex-1">
        <span class="block truncate text-[13.5px] font-medium leading-6 text-ink group-has-[:checked]:text-brand">{{ $slot }}</span>
        @if ($sub)
            <span class="block truncate text-[11.5px] text-dim">{{ $sub }}</span>
        @endif
    </span>
    <span class="relative h-7 w-12 shrink-0 rounded-full bg-line transition-colors group-has-[:checked]:bg-brand">
        <span class="absolute right-0.5 top-0.5 size-6 rounded-full bg-paper shadow transition-transform duration-200 ease-out group-has-[:checked]:-translate-x-5"></span>
    </span>
</label>
