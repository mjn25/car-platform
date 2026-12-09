@extends('layouts.immersive')

@section('title', __('ads.wizard.step4').' — '.__('ads.wizard.counter', ['name' => __('ads.wizard.step4'), 'n' => $step, 'total' => 5]))

@section('content')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-cream/95 backdrop-blur px-2">
        <a href="{{ route('panel.ads.wizard.step', ['ad' => $ad->id, 'step' => $step - 1]) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" aria-label="{{ __('public.back') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('ads.wizard.step4') }}</h1>
        <span class="text-[12px] text-sub tnum">{{ __('ads.wizard.counter', ['name' => __('ads.wizard.step4'), 'n' => $step, 'total' => 5]) }}</span>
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
                {{-- §21 — the body health: single-select sheet with a
                    «نمیدانم» clearing option (the field is optional) --}}
                <div class="py-[9px]">
                    <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('ads.field.body_condition') }}</p>
                    <x-pick-field :label="__('ads.field.body_condition')"
                                  :value="$ad->body_condition !== null ? __('ads.enum.'.$ad->body_condition) : null"
                                  sheet-id="w-body" :empty="__('ads.wizard.empty_field')"/>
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

    <x-sheet id="w-body" :title="__('ads.field.body_condition')">
        <x-option-row name="body_condition" value="" :label="__('ads.wizard.clear')"
                      :selected="$ad->body_condition === null"/>
        @foreach (\App\Modules\Ads\Models\Ad::BODY_CONDITIONS as $body)
            <x-option-row name="body_condition" :value="$body" :label="__('ads.enum.'.$body)"
                          :selected="(string) $ad->body_condition === $body"/>
        @endforeach
    </x-sheet>
@endsection
