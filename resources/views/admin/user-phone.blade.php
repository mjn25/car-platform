@extends('layouts.admin')

@section('title', __('admin.users.reveal_title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.users.file', $user->publicId) }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.users.back_to_file') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.users.reveal_title') }}</h1>
    </header>
@endsection

@section('content')
    {{-- the full number is shown here once; the view was logged (C-T17) --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <div class="rounded-2xl bg-paper p-4 shadow-card">
            <p class="break-all rounded-xl bg-field p-3 text-center text-[16px] font-bold tnum text-ink"><code>{{ $user->phone }}</code></p>
            <a href="{{ route('admin.users.file', $user->publicId) }}" data-haptic="6"
               class="mt-4 grid h-[42px] w-full place-items-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('admin.users.back_to_file') }}
            </a>
        </div>
    </div>
@endsection
