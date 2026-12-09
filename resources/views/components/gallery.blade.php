@props(['images' => [], 'alt' => '', 'id' => 'gallery'])

{{-- §15 Gallery — snap-x slides with the 91% peek and the frame in field;
    the server renders counter "۱/۱۲" and gallery.js keeps it in sync on
    scroll; arrows flip in the ltr space; the lightbox (hidden, z-80)
    opens from any slide with the thumb strip. --}}
@php
    $total = count($images);
@endphp
<div data-gallery data-lightbox="{{ $id }}-lightbox" {{ $attributes }}>
    <div data-gallery-track class="snapx no-scrollbar flex overflow-x-auto" dir="rtl">
        @foreach ($images as $image)
            <button type="button" data-haptic="6" class="aspect-[4/3] w-[91%] shrink-0 ps-4"
                    aria-label="{{ __('public.open_gallery') }}">
                <span class="block size-full overflow-hidden rounded-2xl bg-field">
                    <img src="{{ $image['medium'] }}" alt="{{ $alt }}" loading="lazy" class="size-full object-cover">
                </span>
            </button>
        @endforeach
    </div>
    @if ($total > 1)
        <div class="pointer-events-none relative">
            <div data-gallery-counter data-pattern="{{ \App\Modules\Core\Support\Numbers\FaDigits::plain(1) }}/{{ __('public.gallery_total', ['total' => \App\Modules\Core\Support\Numbers\FaDigits::plain($total)]) }}"
                 class="img-badge absolute bottom-3 left-[calc(9%+28px)] rounded-full px-2.5 py-1 text-[12px] font-bold tnum">
                {{ \App\Modules\Core\Support\Numbers\FaDigits::plain(1) }}/{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($total) }}
            </div>
            <button type="button" data-gallery-prev data-haptic="5"
                    class="absolute bottom-3 left-[calc(9%+4px)] grid size-7 place-items-center rounded-full bg-scrim text-white"
                    aria-label="{{ __('public.gallery_prev') }}">
                <x-icon name="ArrowRight" class="size-4"/>
            </button>
            <button type="button" data-gallery-next data-haptic="5"
                    class="absolute bottom-3 left-[calc(9%+52px)] grid size-7 place-items-center rounded-full bg-scrim text-white"
                    aria-label="{{ __('public.gallery_next') }}">
                <x-icon name="ArrowRight" class="size-4 rotate-180"/>
            </button>
        </div>
    @endif
</div>
<div id="{{ $id }}-lightbox" data-lightbox hidden class="fixed inset-0 z-[80] bg-black">
    <div data-lightbox-backdrop class="absolute inset-0"></div>
    <div class="absolute inset-0 flex flex-col">
        <div class="flex items-center justify-between p-3">
            <span class="text-[14px] font-bold text-white/90 tnum">{{ __('public.gallery_close_hint') }}</span>
            <button type="button" data-lightbox-close class="grid size-10 place-items-center rounded-full bg-scrim text-white" aria-label="{{ __('public.close') }}">
                <x-icon name="XClose" class="size-5"/>
            </button>
        </div>
        <div class="no-scrollbar snapx flex flex-1 items-center overflow-x-auto" dir="rtl">
            @foreach ($images as $image)
                <div data-lightbox-slide="{{ $loop->index }}" class="flex w-full shrink-0 items-center justify-center p-2">
                    <img src="{{ $image['medium'] }}" alt="{{ $alt }}" class="max-h-full max-w-full object-contain">
                </div>
            @endforeach
        </div>
        @if ($total > 1)
            <div class="no-scrollbar flex gap-2 overflow-x-auto p-3" dir="rtl">
                @foreach ($images as $image)
                    <img src="{{ $image['thumb'] }}" alt="" loading="lazy"
                         data-lightbox-thumb="{{ $loop->index }}"
                         class="size-14 shrink-0 rounded-lg border-2 border-transparent object-cover opacity-60">
                @endforeach
            </div>
        @endif
    </div>
</div>
