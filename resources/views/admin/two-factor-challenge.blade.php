@extends('layouts.admin')

@section('title', __('admin.2fa.challenge_title'))

@section('content')
    {{-- §21 — the second-factor challenge; same session-error contract --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('admin.2fa.challenge_title') }}</h1>
                <p class="py-[9px] text-[12.5px] leading-6 text-sub">{{ __('admin.2fa.challenge_intro') }}</p>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif

                <form method="POST" action="{{ route('admin.2fa.challenge') }}">
                    @csrf
                    <div class="py-[9px]">
                        <label for="code" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.2fa.code_label') }}</label>
                        <x-input2 id="code" name="code" type="text" maxlength="6" autocomplete="one-time-code"/>
                    </div>
                    <div class="py-[9px]">
                        <label for="recovery_code" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.2fa.recovery_label') }}</label>
                        <x-input2 id="recovery_code" name="recovery_code" type="text"/>
                    </div>
                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('admin.2fa.confirm_button') }}</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
