@extends('layouts.app')

@php
    $metaTitle = $post->metaTitle();
    $metaDescription = $post->metaDescription();
    $canonical = ($post->canonical_url ?? '') !== '' ? $post->canonical_url : route('blog.show', ['slug' => $post->slug]);
@endphp

@section('title', $metaTitle)
@section('meta')
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    @if ($coverUrl !== null)
        <meta property="og:image" content="{{ $coverUrl }}">
    @endif
    @if ($post->published_at !== null)
        <meta property="article:published_time" content="{{ \Illuminate\Support\Carbon::parse($post->published_at)->toIso8601String() }}">
    @endif
    <script type="application/ld+json">
        {{ json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $metaTitle,
            'description' => $metaDescription,
            'url' => $canonical,
            'image' => $coverUrl,
            'datePublished' => $post->published_at === null ? null : \Illuminate\Support\Carbon::parse($post->published_at)->toIso8601String(),
            'dateModified' => \Illuminate\Support\Carbon::parse($post->updated_at)->toIso8601String(),
            'inLanguage' => 'fa-IR',
            'author' => ['@type' => 'Organization', 'name' => config('app.name')],
            'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
    </script>
@endsection

@section('content')
    <x-app-bar/>

    <article class="page-enter pb-5 md:px-2">
        {{-- the article header --}}
        <header class="px-4 pt-4 md:px-6 md:pt-6">
            <h1 class="text-[19px] font-bold leading-8 md:text-[26px] md:leading-10">{{ $post->title }}</h1>
            @if (($post->excerpt ?? '') !== '')
                <p class="mt-1.5 text-[12.5px] leading-6 text-dim md:text-[14px] md:leading-7">{{ $post->excerpt }}</p>
            @endif
            <p class="mt-2 text-[11px] text-dim tnum">
                {{ __('blog.public.published_at') }}: {{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($post->published_at)) }}
            </p>
        </header>

        {{-- the cover: the alt text is mandatory in the panel (US-C-27) --}}
        @if ($coverUrl !== null)
            <figure class="mt-3 px-4 md:px-6">
                <img src="{{ $coverUrl }}" alt="{{ $post->alt_text ?? $post->title }}"
                     class="aspect-[16/9] w-full rounded-2xl object-cover">
            </figure>
        @endif

        {{-- the sanitized body: rendered ONCE at save (html_input=strip,
            unsafe links off) and echoed here, never the authored markdown --}}
        <div class="prose-blog mx-auto mt-4 max-w-[720px] px-4 md:px-6"
             style="line-height: 2;">
            {!! $post->body_html !!}
        </div>

        <div class="mt-6 px-4 md:px-6">
            <a href="{{ route('blog.index') }}" data-haptic="6"
               class="mx-auto flex h-[42px] max-w-[720px] items-center justify-center rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                {{ __('blog.public.back') }}
            </a>
        </div>
    </article>

    {{-- §10 — the navbar; the blog joins the home and the account --}}
    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('welcome')],
        ['icon' => 'Newspaper', 'label' => __('blog.public.nav'), 'url' => route('blog.index'), 'active' => true],
        ['icon' => 'XUser', 'label' => __('public.account'), 'url' => auth()->check() ? route('panel.home') : route('login')],
    ]"/>
@endsection
