@props(['name', 'value' => null, 'error' => null, 'rows' => 4])

{{-- §9 Textarea2 — same field language as Input2 (leading-7 body). --}}
<div class="w-full">
    <textarea {{ $attributes->merge(['name' => $name, 'id' => $name, 'rows' => $rows,
        'class' => 'w-full resize-none rounded-md2 border-2 bg-field p-4 text-[14px] leading-7 text-ink outline-none transition-colors placeholder:text-sub '
            .($error ? 'border-destructive' : 'border-transparent focus:border-ink')]) }}>{{ $value }}</textarea>
    @if ($error)
        <p class="mt-1.5 flex items-center gap-1 text-[12px] text-brand">
            <x-icon name="AlertTriangle" class="size-3.5"/>
            {{ $error }}
        </p>
    @endif
</div>
