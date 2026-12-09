@extends('layouts.admin')

@section('title', __('admin.management.create_title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.admins') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.management.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.management.create_title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- §21 — the owner-only create form; the store route and the
        maxlength contracts stay --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('error'))
            <p role="alert" class="rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.admins.store') }}" class="mt-4 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            <div class="py-[9px]">
                <label for="name" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.management.column_name') }}</label>
                <x-input2 id="name" name="name" type="text" required maxlength="80"/>
            </div>
            <div class="py-[9px]">
                <label for="email" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.management.column_email') }}</label>
                <x-input2 id="email" name="email" type="email" required maxlength="190"/>
            </div>
            <div class="py-[9px]">
                <label for="role" class="mb-2.5 block text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.management.column_role') }}</label>
                <select id="role" name="role" required
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    @foreach ($roles as $roleKey => $roleLabel)
                        <option value="{{ $roleKey }}">{{ __('admin.roles.'.$roleKey) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.management.store_button') }}</x-btn>
            </div>
        </form>
    </div>
@endsection
