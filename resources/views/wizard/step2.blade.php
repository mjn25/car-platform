@extends('layouts.immersive')

@section('title', __('ads.wizard.step2').' — '.__('ads.wizard.counter', ['name' => __('ads.wizard.step2'), 'n' => $step, 'total' => 5]))

@section('content')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-cream/95 backdrop-blur px-2">
        <a href="{{ route('panel.ads.wizard.step', ['ad' => $ad->id, 'step' => $step - 1]) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" aria-label="{{ __('public.back') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('ads.wizard.step2') }}</h1>
        <span class="text-[12px] text-sub tnum">{{ __('ads.wizard.counter', ['name' => __('ads.wizard.step2'), 'n' => $step, 'total' => 5]) }}</span>
    </header>

    <x-wizard-progress :steps="$steps" :current="$step" :ad-id="$ad->id"/>

    <div class="page-enter px-4 pt-[18px] pb-[96px]">
        <form method="POST" action="{{ route('panel.ads.wizard.save', ['ad' => $ad->id, 'step' => $step]) }}">
            @csrf
            @if ($errors->any())
                <div class="mb-3 rounded-2xl bg-warn-soft p-3 text-[12.5px] leading-6 text-ink">
                    @foreach ($errors->all() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                {{-- §21 — the toman/USD entry toggle: the USD input converts
                    to toman live (USD_TO_TOMAN = 100000, format.js) --}}
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.wizard.currency') }}</p>
                    <div class="flex gap-1 rounded-full bg-field p-1" role="group" aria-label="{{ __('ads.wizard.currency') }}">
                        <label class="h-9 flex-1 cursor-pointer">
                            <input type="radio" name="currency" value="toman" class="peer sr-only" checked>
                            <span class="grid h-full place-items-center rounded-full text-[13px] text-sub peer-checked:bg-paper peer-checked:font-bold peer-checked:text-ink">{{ __('ads.wizard.toman') }}</span>
                        </label>
                        <label class="h-9 flex-1 cursor-pointer">
                            <input type="radio" name="currency" value="usd" class="peer sr-only"
                                   data-currency-switch data-usd-value="{{ $ad->price !== null ? (int) round(((float) $ad->price) / 100000) : '' }}">
                            <span class="grid h-full place-items-center rounded-full text-[13px] text-sub peer-checked:bg-paper peer-checked:font-bold peer-checked:text-ink">{{ __('ads.wizard.usd') }}</span>
                        </label>
                    </div>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.price') }}</p>
                    <div class="relative">
                        <input type="text" inputmode="numeric" data-price-input="price"
                               data-price-target="price" value="{{ $ad->price !== null ? number_format((float) $ad->price) : '' }}"
                               class="h-[52px] w-full rounded-md2 border border-line bg-paper px-4 text-[14px] font-bold text-ink tnum outline-none focus:border-ink"
                               @disabled($ad->price_type !== null && (string) $ad->price_type !== 'fixed')>
                    </div>
                    <p class="mt-1.5 text-[12px] text-ok"><span data-price-echo="price"></span></p>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.price_type') }}</p>
                    <x-pick-field :label="__('ads.field.price_type')"
                                  :value="$ad->price_type !== null ? __('ads.enum.'.$ad->price_type) : null"
                                  sheet-id="w-price-type" :empty="__('ads.wizard.empty_field')"/>
                </div>

                <div class="py-[9px]" data-show-when="sale_type=installment">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.wizard.installment_note') }}</p>
                    <div class="space-y-2">
                        <p class="mb-1.5 text-[12px] font-medium text-ink">{{ __('ads.field.down_payment') }}</p>
                        <x-input2 name="down_payment" type="number" min="0" :value="$ad->down_payment"/>
                        <p class="mb-1.5 text-[12px] font-medium text-ink">{{ __('ads.field.installment_count') }}</p>
                        <x-input2 name="installment_count" type="number" min="0" max="120" :value="$ad->installment_count"/>
                        <p class="mb-1.5 text-[12px] font-medium text-ink">{{ __('ads.field.installment_amount') }}</p>
                        <x-input2 name="installment_amount" type="number" min="0" :value="$ad->installment_amount"/>
                    </div>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.wizard.sale_type') }}</p>
                    <x-pick-field :label="__('ads.wizard.sale_type')"
                                  :value="$ad->sale_type !== null ? __('ads.enum.'.$ad->sale_type) : null"
                                  sheet-id="w-sale-type" :empty="__('ads.wizard.empty_field')"/>
                </div>
            </div>

            {{-- §21 — 50/50: continue (right) + save the draft (left) --}}
            <div class="mt-4 flex gap-2">
                <x-btn type="submit" size="lg" class="flex-1">{{ __('ads.wizard.next') }}</x-btn>
                <button type="submit" formaction="{{ route('panel.ads.wizard.save', ['ad' => $ad->id, 'step' => $step]) }}?redirect=stay"
                        class="h-[52px] flex-1 rounded-full border border-line bg-paper text-[14px] font-medium text-ink active:bg-field">
                    {{ __('ads.panel.save_draft') }}
                </button>
            </div>
        </form>
    </div>

    <x-sheet id="w-price-type" :title="__('ads.field.price_type')">
        @foreach (\App\Modules\Ads\Models\Ad::PRICE_TYPES as $priceType)
            <x-option-row name="price_type" :value="$priceType" :label="__('ads.enum.'.$priceType)"
                          :selected="(string) $ad->price_type === $priceType"/>
        @endforeach
    </x-sheet>

    <x-sheet id="w-sale-type" :title="__('ads.wizard.sale_type')">
        @foreach (\App\Modules\Ads\Models\Ad::SALE_TYPES as $sale)
            <x-option-row name="sale_type" :value="$sale" :label="__('ads.enum.'.$sale)"
                          :selected="(string) $ad->sale_type === $sale"/>
        @endforeach
    </x-sheet>
@endsection
