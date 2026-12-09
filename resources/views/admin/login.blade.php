@extends('layouts.admin')

@section('title', __('admin.login.title'))

@section('content')
    {{-- §21/§22 — the admin login on the same DS form language; the C
        auth contracts (session error/status roles, the POST route) stay --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('admin.login.heading') }}</h1>

                @if (session('error'))
                    <p role="alert" class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
                @endif
                @if (session('status'))
                    <p role="status" class="mx-0 my-3 rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('admin.login') }}">
                    @csrf
                    <div class="py-[9px]">
                        <label for="email" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.login.email') }}</label>
                        <x-input2 id="email" name="email" type="email" :value="old('email')" required/>
                    </div>
                    <div class="py-[9px]">
                        <label for="password" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.login.password') }}</label>
                        <x-input2 id="password" name="password" type="password" required/>
                    </div>
                    <div class="py-[9px]">
                        <x-btn type="submit" size="md" class="w-full">{{ __('admin.login.submit') }}</x-btn>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
