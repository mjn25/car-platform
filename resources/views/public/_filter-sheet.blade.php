{{-- DS-03 — the shared filter sheet (§۲۰): brand tiles (radio, GET), the
    price ladder selects, and the apply/clear footer. The server accepts
    brand/condition/price_min/price_max — the year/mileage/fuel/body rows
    of the reference land when the query grows (registered deviation). --}}
@php
    $ladder = [2, 2.5, 3, 4, 5, 7.5, 10];
    $selectedBrand = (string) ($filters['brand'] ?? '');
@endphp
<x-sheet id="{{ $sheetId }}" :title="__('public.filter_title')" max="range">
    <form method="GET" action="{{ route('ads.index') }}">
        <div class="py-3.5">
            <div class="mb-2.5 text-[13px] font-medium text-ink">{{ __('public.filter_brand') }}</div>
            <div class="grid grid-cols-4 gap-2">
                @foreach ($brands as $brand)
                    <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border text-center transition-colors has-[:checked]:border-ink has-[:checked]:bg-soft has-[:checked]:shadow-none {{ $selectedBrand === $brand->slug ? 'border-ink bg-soft' : 'border-line/90 bg-paper' }}">
                        <input type="radio" name="brand" value="{{ $brand->slug }}" @checked($selectedBrand === $brand->slug) class="sr-only" data-haptic="5">
                        <span class="truncate px-1 text-[12px] {{ $selectedBrand === $brand->slug ? 'font-bold' : '' }}">{{ $brand->name_fa }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="py-3.5">
            <div class="mb-2.5 text-[13px] font-medium text-ink">{{ __('public.filter_price') }} ({{ __('public.toman') }})</div>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex h-[42px] items-center gap-2 rounded-md2 border border-line bg-field px-3">
                    <span class="shrink-0 text-[11px] text-dim">{{ __('public.filter_from') }}</span>
                    <select name="price_min" class="h-full w-full bg-transparent text-[13px] font-bold text-ink outline-none">
                        <option value="">{{ __('public.price_any') }}</option>
                        @foreach ($ladder as $billion)
                            <option value="{{ (int) ($billion * 1_000_000_000) }}" @selected((string) ($filters['price_min'] ?? '') === (string) ($billion * 1_000_000_000))>
                                {{ str_replace('.', mb_chr(0x66B), \App\Modules\Core\Support\Numbers\FaDigits::plain($billion)).' '.__('public.toman') }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="flex h-[42px] items-center gap-2 rounded-md2 border border-line bg-field px-3">
                    <span class="shrink-0 text-[11px] text-dim">{{ __('public.filter_to') }}</span>
                    <select name="price_max" class="h-full w-full bg-transparent text-[13px] font-bold text-ink outline-none">
                        <option value="">{{ __('public.price_any') }}</option>
                        @foreach ($ladder as $billion)
                            <option value="{{ (int) ($billion * 1_000_000_000) }}" @selected((string) ($filters['price_max'] ?? '') === (string) ($billion * 1_000_000_000))>
                                {{ str_replace('.', mb_chr(0x66B), \App\Modules\Core\Support\Numbers\FaDigits::plain($billion)).' '.__('public.toman') }}
                            </option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>
        <div class="flex gap-2 pb-1 pt-2">
            <x-btn type="submit" class="flex-[2]">{{ __('public.apply_filters') }}</x-btn>
            <a href="{{ route('ads.index') }}"
               class="flex flex-1 items-center justify-center rounded-full border border-line bg-paper px-4 text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('public.clear_filters') }}
            </a>
        </div>
    </form>
</x-sheet>
