@props(['label', 'value', 'tone' => 'ink', 'href' => null, 'active' => false, 'sub' => null])

{{-- §24 StatCard — the 4-col dashboard card: a link when href is set
    (click = filter the list); the number keeps the tone (ink/ok/dim/warn). --}}
@php
    $tones = ['ink' => 'text-ink', 'ok' => 'text-ok', 'dim' => 'text-dim', 'warn' => 'text-warn'];
    $base = 'flex flex-col items-center rounded-2xl bg-paper p-3 text-center shadow-card border transition-transform '
        .($active ? 'border-ink' : 'border-ink/40').' active:scale-[0.97]';
@endphp
@if ($href !== null)
    <a href="{{ $href }}" data-haptic="5" {{ $attributes->merge(['class' => $base]) }}>
        <span class="text-[20px] font-bold tnum {{ $tones[$tone] }}">{{ $value }}</span>
        <span class="mt-1 text-[11px] {{ $active ? 'font-bold text-ink' : 'text-sub' }}">{{ $label }}</span>
        @if ($sub)
            <span class="text-[10px] text-dim tnum">{{ $sub }}</span>
        @endif
    </a>
@else
    <div {{ $attributes->merge(['class' => $base]) }}>
        <span class="text-[20px] font-bold tnum {{ $tones[$tone] }}">{{ $value }}</span>
        <span class="mt-1 text-[11px] {{ $active ? 'font-bold text-ink' : 'text-sub' }}">{{ $label }}</span>
        @if ($sub)
            <span class="text-[10px] text-dim tnum">{{ $sub }}</span>
        @endif
    </div>
@endif
