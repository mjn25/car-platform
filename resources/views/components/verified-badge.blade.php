@props(['label'])

{{-- The verification badge (I) — the green pill with the check glyph;
    the label comes from the caller (lang). --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full bg-green-soft px-1.5 py-0.5 text-[10px] font-bold text-green']) }}>
    <x-icon name="CheckCircle2" class="size-3"/>
    {{ $label }}
</span>
