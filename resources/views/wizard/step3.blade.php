@extends('layouts.immersive')

@section('title', __('ads.wizard.step3').' — '.__('ads.wizard.counter', ['name' => __('ads.wizard.step3'), 'n' => $step, 'total' => 5]))

@section('content')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-cream/95 backdrop-blur px-2">
        <a href="{{ route('panel.ads.wizard.step', ['ad' => $ad->id, 'step' => $step - 1]) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" aria-label="{{ __('public.back') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('ads.wizard.step3') }}</h1>
        <span class="text-[12px] text-sub tnum">{{ __('ads.wizard.counter', ['name' => __('ads.wizard.step3'), 'n' => $step, 'total' => 5]) }}</span>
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
                {{-- §20 FuelCard — the 76px icon cards, inline (not a sheet) --}}
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.fuel_type') }}</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['petrol' => 'Fuel', 'diesel' => 'Droplets', 'hybrid' => 'Leaf', 'dual_cng' => 'PlugZap', 'electric' => 'Zap', 'dual_lpg' => 'Flame'] as $fuel => $icon)
                            <label class="flex w-[76px] cursor-pointer flex-col items-center gap-1.5 rounded-xl border py-2.5
                                          {{ (string) $ad->fuel_type === $fuel ? 'border-green bg-green-soft text-ink' : 'border-line bg-paper text-sub' }}">
                                <input type="radio" name="fuel_type" value="{{ $fuel }}"
                                       @checked((string) $ad->fuel_type === $fuel) class="peer sr-only">
                                <x-icon :name="$icon" class="size-5" strokeWidth="1.8"/>
                                <span class="text-[10.5px] leading-4 {{ (string) $ad->fuel_type === $fuel ? 'font-bold' : '' }}">{{ __('ads.enum.'.$fuel) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.gearbox') }}</p>
                    <x-pick-field :label="__('ads.field.gearbox')"
                                  :value="$ad->gearbox !== null ? __('ads.enum.'.$ad->gearbox) : null"
                                  sheet-id="w-gearbox" :empty="__('ads.wizard.empty_field')"/>
                </div>

                {{-- §21 — the color sheet: 3-col swatch cards over §27 hexes --}}
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.color') }}</p>
                    <x-pick-field :label="__('ads.field.color')"
                                  :value="($colors->firstWhere('id', (int) $ad->color_id)->name_fa ?? null)"
                                  sheet-id="w-color" :empty="__('ads.wizard.empty_field')"/>
                </div>
            </div>

            <div class="mt-4 flex gap-2">
                <x-btn type="submit" size="lg" class="flex-1">{{ __('ads.wizard.next') }}</x-btn>
                <button type="submit" formaction="{{ route('panel.ads.wizard.save', ['ad' => $ad->id, 'step' => $step]) }}?redirect=stay"
                        class="h-[52px] flex-1 rounded-full border border-line bg-paper text-[14px] font-medium text-ink active:bg-field">
                    {{ __('ads.panel.save_draft') }}
                </button>
            </div>
        </form>
    </div>

    <x-sheet id="w-gearbox" :title="__('ads.field.gearbox')">
        @foreach (\App\Modules\Ads\Models\Ad::GEARBOXES as $gearbox)
            <x-option-row name="gearbox" :value="$gearbox" :label="__('ads.enum.'.$gearbox)"
                          :selected="(string) $ad->gearbox === $gearbox"/>
        @endforeach
    </x-sheet>

    <x-sheet id="w-color" :title="__('ads.field.color')" max="color">
        <div class="grid grid-cols-3 gap-2">
            @foreach ($colors as $color)
                @php($hex = __('ads.color_hex.'.$color->name_fa) !== 'ads.color_hex.'.$color->name_fa ? __('ads.color_hex.'.$color->name_fa) : null)
                <label class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl border py-3.5
                              {{ (int) $ad->color_id === (int) $color->id ? 'border-green bg-green-soft' : 'border-line' }}">
                    <input type="radio" name="color_id" value="{{ $color->id }}"
                           @checked((int) $ad->color_id === (int) $color->id) class="peer sr-only">
                    <span class="size-9 rounded-full border border-line"
                          style="background: {{ $hex ?? 'var(--color-field)' }}"></span>
                    <span class="text-[11.5px] leading-4">{{ $color->name_fa }}</span>
                    @if ((int) $ad->color_id === (int) $color->id)
                        <span class="grid size-[18px] place-items-center rounded-full bg-scrim/60 text-white">
                            <x-icon name="Check" class="size-2.5" strokeWidth="4"/>
                        </span>
                    @endif
                </label>
            @endforeach
        </div>
    </x-sheet>
@endsection
