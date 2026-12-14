@extends('layouts.app')

@section('title', __('blog.public.title').' — '.__('blog.public.slogan'))
@section('meta')
    <meta name="description" content="{{ __('public.home_desc') }}">
    <link rel="canonical" href="{{ route('blog.index') }}">
@endsection

@section('content')
    <x-app-bar/>

    {{-- P — the blog index: the title band and the category chips --}}
    <div class="page-enter px-4 pt-4 md:px-6"
         style="background: linear-gradient(to bottom, color-mix(in srgb, var(--color-soft) 70%, transparent) 0%, color-mix(in srgb, var(--color-soft) 70%, transparent) 40%, transparent 100%);">
        <h1 class="text-[19px] font-bold leading-8 md:text-[24px]">{{ __('blog.public.title') }}</h1>
        <p class="mt-0.5 text-[12.5px] leading-6 text-dim md:text-[14px]">{{ __('blog.public.slogan') }}</p>

        <div class="no-scrollbar mt-3 flex gap-1.5 overflow-x-auto pb-1">
            <a href="{{ route('blog.index') }}"
               class="shrink-0 rounded-full px-3 py-1.5 text-[12px] font-medium {{ count(request()->query()) === 0 ? 'bg-ink text-paper' : 'border border-line bg-paper text-ink' }}">
                {{ __('blog.public.all_categories') }}
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('blog.index', ['category' => $category->slug]) }}"
                   class="shrink-0 rounded-full px-3 py-1.5 text-[12px] font-medium {{ (request()->query('category') ?? '') === $category->slug ? 'bg-ink text-paper' : 'border border-line bg-paper text-ink' }}">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="page-enter px-4 pb-5 pt-3 dark:bg-white/[0.10] md:px-6">
        @if (count($posts) > 0)
            <div class="grid grid-cols-1 gap-x-3 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    @php($cover = \App\Modules\Blog\Support\BlogCovers::url($post->featured_image_path))
                    <a href="{{ route('blog.show', ['slug' => $post->slug]) }}"
                       class="group flex flex-col overflow-hidden rounded-2xl bg-paper shadow-card transition-transform active:scale-[0.985]">
                        @if ($cover !== null)
                            <img src="{{ $cover }}" alt="{{ $post->alt_text ?? $post->title }}"
                                 class="aspect-[16/9] w-full object-cover" loading="lazy">
                        @endif
                        <div class="flex flex-1 flex-col p-3">
                            <h2 class="text-[14.5px] font-bold leading-6">{{ $post->title }}</h2>
                            @if (($post->excerpt ?? '') !== '')
                                <p class="mt-1 line-clamp-2 text-[12px] leading-5 text-dim">{{ $post->excerpt }}</p>
                            @endif
                            <span class="mt-auto flex items-center justify-between pt-2 text-[11px] text-dim tnum">
                                {{ __('blog.public.published_at') }}: {{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($post->published_at)) }}
                                <span class="font-bold text-brand">{{ __('blog.public.read_more') }}</span>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $posts->links() }}
            </div>
        @else
            <div class="py-14 text-center">
                <x-icon name="Newspaper" class="mx-auto size-14 text-dim" strokeWidth="1.2"/>
                <h3 class="mt-3 text-[15px] font-bold">{{ __('blog.public.empty_title') }}</h3>
                <p class="mx-auto mt-1 max-w-[280px] text-[13px] text-dim">{{ __('blog.public.empty_sub') }}</p>
            </div>
        @endif
    </div>

    {{-- §10 — the navbar; the blog joins the home and the account --}}
    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('welcome')],
        ['icon' => 'Newspaper', 'label' => __('blog.public.nav'), 'url' => route('blog.index'), 'active' => true],
        ['icon' => 'XUser', 'label' => __('public.account'), 'url' => auth()->check() ? route('panel.home') : route('login')],
    ]"/>
@endsection
