@props(['series' => [], 'valueKey' => 'views', 'tone' => 'brand'])

{{-- The Tehran-day series (module N) as pure CSS bars — LTR axis, the
    height scaled against the series max, a min 2px, server tooltips. --}}
@php
    $max = 1;
    foreach ($series as $day) {
        $max = max($max, (int) ($day[$valueKey] ?? 0));
    }
@endphp
<div {{ $attributes->merge(['class' => 'flex h-[120px] items-end gap-[3px]']) }} dir="ltr">
    @forelse ($series as $day)
        @php($value = (int) ($day[$valueKey] ?? 0))
        <div class="flex-1 rounded-t-sm {{ $tone === 'brand' ? 'bg-brand' : 'bg-green' }}"
             style="height: {{ max(2, (int) round($value / $max * 118)) }}px"
             title="{{ ($day['date'] ?? '') }} — {{ $value }}"></div>
    @empty
        <div class="flex-1 text-center text-[12px] text-dim" dir="rtl">—</div>
    @endforelse
</div>
