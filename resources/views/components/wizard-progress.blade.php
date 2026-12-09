@props(['steps', 'current', 'adId'])

{{-- §21 — the segmented progress: 14.36px bullets (past: green fill +
    check, current: green ring + paper dot, next: outlined field), the
    1.5px connector with the green fill up to the current step, the 52px
    columns with the 10.35px names; past steps link back (GET the draft). --}}
@php
    $names = ['vehicle' => __('ads.wizard.step1'), 'price' => __('ads.wizard.step2'),
        'specs' => __('ads.wizard.step3'), 'health' => __('ads.wizard.step4'), 'final' => __('ads.wizard.step5')];
@endphp
<div class="px-4 pt-[14px]" aria-label="{{ __('ads.wizard.progress') }}">
    <div class="flex justify-between">
        @foreach ($steps as $index => $key)
            @php($n = $index + 1)
            @if ($n < $current)
                <a href="{{ route('panel.ads.wizard.step', ['ad' => $adId, 'step' => $n]) }}" data-haptic="5"
                   class="flex w-[52px] flex-col items-center gap-[8px]" aria-current="false">
                    <span class="grid size-[14.36px] place-items-center rounded-full bg-green text-on-green">
                        <x-icon name="Check" class="size-[8.4px]" strokeWidth="3.5"/>
                    </span>
                    <span class="text-[10.35px] font-bold leading-none text-ink">{{ $names[$key] }}</span>
                </a>
            @elseif($n === $current)
                <span class="flex w-[52px] flex-col items-center gap-[8px]" aria-current="step">
                    <span class="grid size-[14.36px] place-items-center rounded-full bg-green ring-[2.52px] ring-green/20">
                        <span class="size-[5.04px] rounded-full bg-paper"></span>
                    </span>
                    <span class="text-[10.35px] font-bold leading-none text-ink">{{ $names[$key] }}</span>
                </span>
            @else
                <span class="flex w-[52px] flex-col items-center gap-[8px]" aria-current="false">
                    <span class="size-[14.36px] rounded-full border border-line bg-field"></span>
                    <span class="text-[10.35px] font-bold leading-none text-sub">{{ $names[$key] }}</span>
                </span>
            @endif
        @endforeach
    </div>
    <div class="-mx-4 mt-[6.43px] h-[1.5px] rounded-full bg-line relative overflow-hidden">
        <div class="absolute inset-y-0 start-0 rounded-full bg-green transition-[width] duration-300"
             style="width: {{ (int) (($current - 1) / (count($steps) - 1) * 100) }}%"></div>
    </div>
</div>
