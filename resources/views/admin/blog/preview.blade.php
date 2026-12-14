@extends('layouts.app')

@section('title', $post->metaTitle())

@section('content')
    <article class="page-enter pb-5">
        <header class="px-4 pt-4">
            <p class="mb-2 rounded-2xl bg-warn-soft p-3 text-center text-[12px] font-bold text-ink">
                {{ __('blog.panel.preview') }} — {{ __('blog.panel.column_status') }}: {{ __('blog.panel.status_'.$post->status) }}
            </p>
            <h1 class="text-[19px] font-bold leading-8">{{ $post->title }}</h1>
            @if (($post->excerpt ?? '') !== '')
                <p class="mt-1.5 text-[12.5px] leading-6 text-dim">{{ $post->excerpt }}</p>
            @endif
        </header>

        @if (($post->featured_image_path ?? '') !== '')
            <figure class="mt-3 px-4">
                <img src="{{ $coverUrl }}" alt="{{ $post->alt_text ?? '' }}" class="aspect-[16/9] w-full rounded-2xl object-cover">
            </figure>
        @endif

        {{-- the same sanitized body the public page renders --}}
        <div class="mx-auto mt-4 max-w-[720px] px-4" style="line-height: 2;">
            {!! $post->body_html !!}
        </div>

        <div class="mt-6 px-4">
            <a href="{{ route('admin.blog.edit', ['post' => $post->id]) }}" data-haptic="6"
               class="mx-auto flex h-[42px] max-w-[720px] items-center justify-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('blog.panel.edit_title') }}
            </a>
        </div>
    </article>
@endsection
