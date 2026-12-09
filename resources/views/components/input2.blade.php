@props(['name', 'value' => null, 'error' => null, 'type' => 'text'])

{{-- §9 Input2 — the 42px field: field bg, transparent border that turns
    ink on focus; error swaps in the destructive border + inline message
    (AlertTriangle 3.5). The FLAT_INPUT wizard variant: add
    `class="border border-line bg-transparent"` from the caller. --}}
<div class="w-full">
    <input {{ $attributes->merge(['type' => $type, 'name' => $name, 'id' => $name, 'value' => $value,
        'class' => 'h-[42px] w-full rounded-md2 border-2 bg-field px-4 text-[14px] text-ink outline-none transition-colors placeholder:text-sub '
            .($error ? 'border-destructive' : 'border-transparent focus:border-ink')]) }}>
    @if ($error)
        <p class="mt-1.5 flex items-center gap-1 text-[12px] text-brand">
            <x-icon name="AlertTriangle" class="size-3.5"/>
            {{ $error }}
        </p>
    @endif
</div>
