@extends('layouts.app')

@section('title', __('blog.public.gone_title'))

@section('content')
    {{-- the permanent 410 page: like the ads gone page, no content leaks --}}
    <div class="page-enter flex min-h-dvh flex-col items-center justify-center px-4 text-center">
        <x-icon name="Newspaper" class="size-14 text-dim" strokeWidth="1.2"/>
        <h1 class="mt-3 text-[16px] font-bold">{{ __('blog.public.gone_title') }}</h1>
        <p class="mt-1 max-w-[280px] text-[13px] leading-6 text-dim">{{ __('blog.public.gone_body') }}</p>
        <a href="{{ route('blog.index') }}" data-haptic="6"
           class="mt-4 inline-flex h-10 items-center rounded-full border border-line bg-paper px-5 text-[13px] font-bold text-ink active:bg-field">
            {{ __('blog.public.gone_back') }}
        </a>
    </div>
@endsection
