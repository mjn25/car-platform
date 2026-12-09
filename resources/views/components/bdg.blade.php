@props(['tone' => 'plain'])

{{-- §9 Bdg — small status badge; tones are fixed by the reference. --}}
<span {{ $attributes->merge(['class' => 'inline-block rounded-lg px-2 py-1 text-[11px] font-bold '.([
    'plain' => 'bg-field text-sub',
    'new' => 'bg-brand text-onbrand',
    'off' => 'bg-field text-dim dark:bg-white/[0.15] dark:text-white',
    'warn' => 'bg-warn-soft text-warn',
    'teal' => 'bg-teal-soft text-teal',
    'bad' => 'bg-brand-soft text-brand',
    'solid' => 'bg-ink text-cream',
][$tone])]) }}>
    {{ $slot }}
</span>
