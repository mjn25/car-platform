@extends('layouts.app')

@section('title', __('public.gone_title'))

@section('content')
    <div class="grid min-h-dvh place-items-center px-6 text-center">
        <div>
            <x-icon name="CarFront" class="mx-auto size-14 text-dim" strokeWidth="1.2"/>
            <h1 class="mt-3 text-[15px] font-bold">{{ __('public.gone_title') }}</h1>
            <p class="mx-auto mt-1 max-w-[300px] text-[13px] leading-6 text-dim">{{ __('public.gone_body') }}</p>
            <a href="{{ route('ads.index') }}" data-haptic="6"
               class="mt-4 inline-flex h-10 items-center rounded-full bg-brand px-5 text-[13px] font-bold text-onbrand active:bg-brand-pressed">
                {{ __('public.gone_back') }}
            </a>
        </div>
    </div>
@endsection
