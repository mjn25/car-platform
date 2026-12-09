@extends('layouts.immersive')

@section('title', __('identity.auth.otp_title'))

@section('content')
    {{-- DS-08 §21 — the OTP step; B-T15/B-T31 keep holding: only the masked
        phone is rendered, never the full number, and the resend link keeps
        the route('login') contract --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('identity.auth.otp_heading') }}</h1>
                <p class="pb-1 text-[12.5px] leading-6 text-dim">
                    {{ __('identity.auth.otp_sent_to', ['phone' => $maskedPhone]) }}
                </p>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif

                <form method="POST" action="{{ route('auth.otp.verify') }}">
                    @csrf
                    <div class="py-[9px]">
                        <label for="code" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.code_label') }}</label>
                        <x-input2 name="code" inputmode="numeric" maxlength="10" autocomplete="one-time-code" required/>
                    </div>
                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('identity.auth.code_submit') }}</x-btn>
                    </div>
                </form>

                <div class="my-1 h-px bg-line/60"></div>
                <p class="py-[9px] text-center">
                    <a href="{{ route('login') }}" class="text-[12.5px] leading-6 text-dim">{{ __('identity.auth.otp_edit_number') }}</a>
                </p>
            </div>
        </div>
    </div>
@endsection
