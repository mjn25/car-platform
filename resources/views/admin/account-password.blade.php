@extends('layouts.admin')

@section('title', __('admin.password.title'))

@section('content')
    {{-- §21 — the password change (including the forced one, C §6.2.6);
        the roles of the notices and the POST route are untouched --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <h1 class="text-[17px] font-bold">{{ __('admin.password.title') }}</h1>

        @if ($admin->must_change_password)
            <p role="status" class="mt-3 rounded-2xl bg-warn-soft p-3 text-[12.5px] leading-6 text-ink">{{ __('admin.password.must_change_notice') }}</p>
        @endif

        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.password.update') }}" class="mt-4 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            <div class="py-[9px]">
                <label for="current_password" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.password.current_label') }}</label>
                <x-input2 id="current_password" name="current_password" type="password" required/>
            </div>
            <div class="py-[9px]">
                <label for="new_password" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.password.new_label') }}</label>
                <x-input2 id="new_password" name="new_password" type="password" required/>
            </div>
            <div class="py-[9px]">
                <label for="new_password_confirmation" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.password.confirm_label') }}</label>
                <x-input2 id="new_password_confirmation" name="new_password_confirmation" type="password" required/>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.password.save_button') }}</x-btn>
            </div>
        </form>
    </div>
@endsection
