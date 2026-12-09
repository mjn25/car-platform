@props(['id', 'title', 'max' => 'default'])

{{-- §18 Bottom sheet shell — the one pattern for every sheet: backdrop
    (touch = close), the 28px-top paper panel with the drag handle, the
    17px title with the field close button, a scrollable body and an
    optional footer. max: default 88 / brand 80 / range 92 / color 72. --}}
@php
    $maxHeight = ['default' => '88%', 'brand' => '80%', 'range' => '92%', 'color' => '72%'][$max];
@endphp
<div id="{{ $id }}" data-sheet hidden class="fixed inset-0 z-50" {{ $attributes }}>
    <div data-sheet-close class="absolute inset-0 bg-black/40 backdrop-blur-[2px]"></div>
    <div data-sheet-panel tabindex="-1"
         class="thin-scroll absolute inset-x-0 bottom-0 mx-auto flex max-h-[var(--sheet-max)] max-w-[520px] flex-col overflow-hidden rounded-t-[28px] bg-paper shadow-sheet outline-none"
         style="--sheet-max: {{ $maxHeight }}">
        <div class="flex justify-center pt-2.5"><span class="h-1.5 w-10 rounded-full bg-line"></span></div>
        <div class="flex items-center justify-between px-5 pb-1 pt-3">
            <h2 class="text-[17px] font-bold">{{ $title }}</h2>
            <button type="button" data-sheet-close data-haptic="6"
                    class="grid size-9 place-items-center rounded-full bg-field text-sub" aria-label="{{ __('public.close') }}">
                <x-icon name="XClose" class="size-5"/>
            </button>
        </div>
        <div class="thin-scroll overflow-y-auto overscroll-contain px-5 py-3">
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="border-t border-line px-5 pt-3 pb-3">{{ $footer }}</div>
        @endisset
    </div>
</div>
