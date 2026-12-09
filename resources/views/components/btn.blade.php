@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'loading' => false])

{{-- §9 Btn — always haptic(6); sizes sm/md/lg; monochrome variants only. --}}
<button {{ $attributes->merge(['type' => $type, 'data-haptic' => '6']) }}
        class="relative inline-flex items-center justify-center gap-2 rounded-full font-medium transition-all select-none disabled:opacity-45 disabled:shadow-none active:scale-[0.97]
               {{ ['sm' => 'h-9 px-3.5 text-[12.5px]', 'md' => 'h-[42px] px-4 text-[13.5px]', 'lg' => 'h-[42px] px-6 text-[14px]'][$size] }}
               {{ [
                   'primary' => 'bg-brand text-onbrand active:bg-brand-pressed',
                   'secondary' => 'border border-line bg-paper text-ink active:bg-field',
                   'ghost' => 'text-ink/80 active:bg-ink/5',
                   'success' => 'bg-brand text-onbrand active:bg-brand-pressed',
                   'danger' => 'bg-destructive text-onbrand active:bg-destructive/90',
                   'dark' => 'bg-ink text-cream active:opacity-90',
               ][$variant] }}">
    @if ($loading)
        <x-icon name="LoaderCircle" class="size-[18px] animate-spin"/>
    @endif
    {{ $slot }}
</button>
