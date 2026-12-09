@props(['href', 'active' => false])

{{-- §12 BrandChip — a GET link (no client state): active = solid ink. --}}
<a href="{{ $href }}" data-haptic="6" @if ($active) aria-pressed="true" @endif
   {{ $attributes->merge(['class' => 'inline-flex h-7 max-w-[104px] shrink-0 items-center gap-1 truncate rounded-[8px] border px-2 text-[11.5px] font-medium transition-colors active:scale-[0.97] '
       .($active ? 'border-ink bg-ink text-cream' : 'border-line bg-paper text-ink')]) }}>
    {{ $slot }}
</a>
