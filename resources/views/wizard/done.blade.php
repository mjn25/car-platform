@extends('layouts.immersive')

@section('title', __('ads.wizard.step5'))

@section('content')
    {{-- §21 SuccessScreen — centered, a 24-size green-soft circle with
        the party popper (publish) or the check (draft), two full-width
        buttons; min-h-dvh keeps it clear of the app chrome --}}
    <div class="mx-auto flex min-h-dvh max-w-[360px] flex-col items-center justify-center px-4 text-center">
        <div class="grid size-24 place-items-center rounded-full bg-green-soft">
            @if ($published)
                <x-icon name="PartyPopper" class="size-11 text-green" strokeWidth="1.8"/>
            @else
                <x-icon name="Check" class="size-12 text-green" strokeWidth="2.5"/>
            @endif
        </div>
        <h1 class="mt-5 text-[19px] font-bold">
            {{ $published ? __('ads.wizard.done_publish_title') : __('ads.wizard.done_draft_title') }}
        </h1>
        <p class="mt-2 text-[13px] leading-6 text-sub">
            {{ $published ? __('ads.wizard.done_publish_text') : __('ads.wizard.done_draft_text') }}
        </p>
        <div class="mt-5 w-full space-y-2">
            @if ($published && $adId > 0)
                <a href="{{ route('panel.ads.preview', $adId) }}" data-haptic="6"
                   class="grid h-[42px] w-full place-items-center rounded-full bg-brand text-[14px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('ads.wizard.view_ad') }}
                </a>
            @else
                <a href="{{ route('panel.ads.wizard.start') }}" data-haptic="6"
                   class="grid h-[42px] w-full place-items-center rounded-full bg-brand text-[14px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('ads.wizard.continue_wizard') }}
                </a>
            @endif
            <a href="{{ route('panel.ads.index') }}" data-haptic="6"
               class="grid h-[42px] w-full place-items-center rounded-full border border-line bg-paper text-[14px] font-medium text-ink active:bg-field">
                {{ __('ads.wizard.my_ads') }}
            </a>
        </div>
    </div>
@endsection
