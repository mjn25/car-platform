@extends('layouts.admin')

@section('title', __('admin.2fa.setup_title'))

@section('content')
    {{-- §21 — the 2FA enrollment: the secret and the otpauth URI stay
        copyable codes, the confirm route is untouched --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('admin.2fa.setup_title') }}</h1>
                <p class="py-[9px] text-[12.5px] leading-6 text-sub">{{ __('admin.2fa.setup_intro') }}</p>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif

                <div class="rounded-xl bg-field p-3">
                    <p class="text-[12.5px] font-bold text-ink">{{ __('admin.2fa.secret_label') }}</p>
                    <p class="mt-1 break-all text-[13px] font-bold tnum text-ink"><code>{{ $secret }}</code></p>
                    <p class="mt-2.5 text-[11px] text-dim">{{ __('admin.2fa.otpauth_label') }}</p>
                    <p class="mt-0.5 break-all text-[11px] leading-5 text-sub"><code>{{ $uri }}</code></p>
                </div>

                <form method="POST" action="{{ route('admin.2fa.setup') }}">
                    @csrf
                    <div class="py-[9px]">
                        <label for="code" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.2fa.code_label') }}</label>
                        <x-input2 id="code" name="code" type="text" maxlength="6" required autocomplete="one-time-code"/>
                    </div>
                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('admin.2fa.setup_confirm_button') }}</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
