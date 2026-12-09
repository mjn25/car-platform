@extends('layouts.immersive')

@section('title', __('ads.wizard.step1').' — '.__('ads.wizard.counter', ['name' => __('ads.wizard.step1'), 'n' => $step, 'total' => 5]))

@section('content')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-cream/95 backdrop-blur px-2">
        <a href="{{ route('panel.ads.index') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" aria-label="{{ __('public.back') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('ads.wizard.step1') }}</h1>
        <span class="text-[12px] text-sub tnum">{{ __('ads.wizard.counter', ['name' => __('ads.wizard.step1'), 'n' => $step, 'total' => 5]) }}</span>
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
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.brand') }} / {{ __('ads.field.model') }}</p>
                    <x-pick-field :label="__('ads.wizard.brand_model')"
                                  :value="($brands->firstWhere('id', (int) $ad->brand_id)->name_fa ?? '')
                                      .($ad->model_id !== null ? ' '.($models->firstWhere('id', (int) $ad->model_id)->name_fa ?? '') : '')"
                                  sheet-id="w-brand" :empty="__('ads.wizard.empty_field')"/>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.year_calendar') }}</p>
                    <div class="flex gap-1 rounded-full bg-field p-1">
                        @foreach (\App\Modules\Ads\Models\Ad::CALENDARS as $calendar)
                            <label class="h-9 flex-1 cursor-pointer">
                                <input type="radio" name="year_calendar" value="{{ $calendar }}"
                                       @checked((string) $ad->year_calendar === $calendar) class="peer sr-only">
                                <span class="grid h-full place-items-center rounded-full text-[13px] text-sub peer-checked:bg-paper peer-checked:font-bold peer-checked:text-ink">
                                    {{ __('ads.enum.'.$calendar) }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.year') }}</p>
                    <x-input2 name="year" type="number" min="1340" :value="$ad->year"/>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.condition') }}</p>
                    <x-pick-field :label="__('ads.field.condition')"
                                  :value="$ad->condition !== null ? __('ads.enum.'.$ad->condition) : null"
                                  sheet-id="w-condition" :empty="__('ads.wizard.empty_field')"/>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.city') }}</p>
                    <x-pick-field :label="__('ads.field.city')"
                                  :value="($cities->firstWhere('id', (int) $ad->city_id)->name_fa ?? null)"
                                  sheet-id="w-city" :empty="__('ads.wizard.empty_field')"/>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.mileage') }}</p>
                    <x-input2 name="mileage" type="number" min="0" :value="$ad->mileage"/>
                </div>
            </div>

            {{-- §21 — step 1: a single full-width continue button --}}
            <div class="mt-4">
                <x-btn type="submit" size="lg" class="w-full">{{ __('ads.wizard.next') }}</x-btn>
            </div>
        </form>
    </div>

    {{-- §21 — the brand/model sheet: the search, the 8 main tiles, the
        other brands as rows, then the models of the chosen brand --}}
    <x-sheet id="w-brand" :title="__('ads.wizard.select_brand')" max="brand">
        <div class="relative mb-3">
            <x-icon name="XSearch" class="pointer-events-none absolute start-3.5 top-1/2 size-4 -translate-y-1/2 text-sub"/>
            <input type="search" data-filter-input :placeholder="__('ads.wizard.search_brand')"
                   class="h-[42px] w-full rounded-full bg-field ps-10 pe-4 text-[14px] text-ink outline-none placeholder:text-sub">
        </div>
        <div data-filter-list class="space-y-3">
            <div class="grid grid-cols-4 gap-2">
                @foreach ($brands->take(8) as $brand)
                    <div data-filter-row="{{ $brand->name_fa.' '.$brand->name_en }}">
                        <x-brand-tile name="brand_id" :value="$brand->id" :label="$brand->name_fa"
                                      :selected="(int) $ad->brand_id === (int) $brand->id"
                                      data-autosubmit/>
                    </div>
                @endforeach
            </div>
            @foreach ($brands->skip(8) as $brand)
                <div data-filter-row="{{ $brand->name_fa.' '.$brand->name_en }}">
                    <x-option-row name="brand_id" :value="$brand->id" :label="$brand->name_fa"
                                  :selected="(int) $ad->brand_id === (int) $brand->id"
                                  :sub="$brand->name_en" data-autosubmit/>
                </div>
            @endforeach

            @if ($models->count() > 0)
                <p class="pt-2 text-[12.5px] font-bold text-ink">{{ __('ads.wizard.select_model') }}</p>
                @foreach ($models as $model)
                    <div data-filter-row="{{ $model->name_fa.' '.$model->slug }}">
                        <x-option-row name="model_id" :value="$model->id" :label="$model->name_fa"
                                      :selected="(int) $ad->model_id === (int) $model->id"
                                      :sub="$model->slug"/>
                    </div>
                @endforeach
            @endif
        </div>
        <x-slot:footer>
            <div class="flex gap-2">
                <button type="button" data-sheet-close data-haptic="6"
                        class="h-11 flex-[2] rounded-full bg-brand text-[14px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('ads.wizard.choose') }}
                </button>
                <button type="button" data-clear-group="brand_id,model_id" data-haptic="6"
                        class="h-11 flex-1 rounded-full border border-line bg-paper text-[14px] font-medium text-ink active:bg-field">
                    {{ __('ads.wizard.clear') }}
                </button>
            </div>
        </x-slot:footer>
    </x-sheet>

    <x-sheet id="w-condition" :title="__('ads.field.condition')">
        @foreach (\App\Modules\Ads\Models\Ad::CONDITIONS as $condition)
            <x-option-row name="condition" :value="$condition" :label="__('ads.enum.'.$condition)"
                          :selected="(string) $ad->condition === $condition"/>
        @endforeach
    </x-sheet>

    <x-sheet id="w-city" :title="__('ads.field.city')">
        @foreach ($cities as $city)
            <x-option-row name="city_id" :value="$city->id" :label="$city->name_fa"
                          :selected="(int) $ad->city_id === (int) $city->id"/>
        @endforeach
    </x-sheet>
@endsection
