@extends('layouts.immersive')

@section('title', __('identity.auth.login_title'))

@section('content')
    {{-- DS-08 §21 — the user auth surfaces on the same DS form language as
        the admin login; the B contracts (route, field name, session
        error/status roles) stay byte-compatible --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('identity.auth.login_heading') }}</h1>
                <p class="pb-1 text-[12.5px] leading-6 text-dim">{{ __('identity.auth.login_intro') }}</p>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif
                @if (session('status'))
                    <p role="status" class="mx-0 my-3 rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('auth.otp.send') }}">
                    @csrf
                    <div class="py-[9px]">
                        <label for="phone" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('identity.auth.phone_label') }}</label>
                        <x-input2 name="phone" type="tel" inputmode="tel" autocomplete="tel" required/>
                    </div>
                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('identity.auth.phone_submit') }}</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
