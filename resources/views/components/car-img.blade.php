@props(['src' => null, 'alt' => '', 'ratio' => '4/3'])

{{-- §9 CarImg — the image well: field background, aspect-ratio guarded
    (default 4/3), lazy; an empty src renders the CarFront fallback
    (gradient field→cream, dim 1.5). data-carimg lets gallery.js wire the
    onError fallback for broken URLs in a later step. --}}
<div class="grid place-items-center overflow-hidden bg-field" style="aspect-ratio: {{ $ratio }};" data-carimg>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" class="size-full object-cover">
    @else
        <x-icon name="CarFront" class="size-10 text-dim" strokeWidth="1.5"/>
    @endif
</div>
