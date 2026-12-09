@props(['title'])

{{-- §9 SectionTitle — 15px bold heading with an optional right-side slot
    (count, "see all"). First child renders at the inline-start (right in
    RTL), the slot at the far end. --}}
<div {{ $attributes->merge(['class' => 'mb-3 flex items-center justify-between']) }}>
    <h2 class="text-[15px] font-bold">{{ $title }}</h2>
    @isset($slot)
        {{ $slot }}
    @endisset
</div>
