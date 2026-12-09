@extends('layouts.admin')

@section('title', __('admin.management.created_title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.admins') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.management.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.management.created_title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- C-T29: the temporary password is shown exactly ONCE --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ __('admin.management.temp_password_note') }}</p>

        <div class="mt-3 rounded-2xl bg-paper p-4 shadow-card">
            <p class="break-all rounded-xl bg-field p-3 text-center text-[16px] font-bold tnum text-ink"><code>{{ $temporaryPassword }}</code></p>
            <p class="mt-3 text-[12.5px] leading-6 text-sub">{{ __('admin.management.created_for', ['name' => $admin->name, 'email' => $admin->email]) }}</p>
            <a href="{{ route('admin.admins') }}" data-haptic="6"
               class="mt-4 grid h-[42px] w-full place-items-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('admin.management.title') }}
            </a>
        </div>
    </div>
@endsection
