@extends('layouts.admin')

@section('title', __('blog.panel.list_title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('blog.panel.list_title') }}</h1>
        @can('blog.write')
            <a href="{{ route('admin.blog.create') }}" data-haptic="6"
               class="ml-2 grid h-8 place-items-center rounded-full bg-brand px-3 text-[12px] font-bold text-onbrand">
                <span class="flex items-center gap-1"><x-icon name="Plus" class="size-4"/> {{ __('blog.panel.new_post') }}</span>
            </a>
        @endcan
    </header>
@endsection

@section('content')
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>
        @endif

        {{-- the filter card --}}
        <form method="GET" action="{{ route('admin.blog') }}"
              class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.filter_search') }}</p>
                <x-input2 name="search" type="text" :value="$filters['search']"/>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.filter_status') }}</p>
                <select name="status"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    <option value="">—</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @if ($filters['status'] === $status) selected @endif>{{ __('blog.panel.status_'.$status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.audit.filter_submit') }}</x-btn>
            </div>
        </form>

        <div class="mt-3 flex items-center justify-between gap-2">
            <a href="{{ route('admin.blog.categories') }}" data-haptic="6"
               class="inline-flex h-9 items-center gap-1.5 rounded-full border border-line bg-paper px-3.5 text-[12.5px] font-medium text-ink">
                <x-icon name="Database" class="size-4"/> {{ __('blog.panel.categories_title') }}
            </a>
            <span class="text-[12px] text-sub tnum">{{ __('public.count_ads', ['n' => $posts->total()]) }}</span>
        </div>

        {{-- the management table --}}
        <div class="mt-3 overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[720px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.column_title') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.column_status') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.column_published') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.column_actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($posts as $post)
                    <tr class="border-t border-line/60">
                        <td class="max-w-[280px] px-3 py-2.5">
                            <a href="{{ route('admin.blog.edit', ['post' => $post->id]) }}" class="font-bold text-brand">{{ $post->title }}</a>
                            <br><small class="text-[11px] text-sub">{{ $post->slug }}</small>
                        </td>
                        <td class="px-3 py-2.5">
                            @if ($post->deleted_at !== null)
                                <x-bdg tone="off">{{ __('blog.panel.status_deleted') }}</x-bdg>
                            @else
                                <x-bdg :tone="$post->status === 'published' ? 'new' : 'off'">{{ __('blog.panel.status_'.$post->status) }}</x-bdg>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 tnum">
                            {{ $post->published_at === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($post->published_at)) }}
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-2">
                                @unless ($post->deleted_at !== null)
                                    <a href="{{ route('admin.blog.edit', ['post' => $post->id]) }}" class="text-[11.5px] font-bold text-brand">{{ __('blog.panel.edit_title') }}</a>
                                    <a href="{{ route('admin.blog.preview', ['post' => $post->id]) }}" class="text-[11.5px] text-sub">{{ __('blog.panel.preview') }}</a>
                                @endunless
                                @can('blog.publish')
                                    @unless ($post->deleted_at !== null || $post->status === 'published')
                                        <form method="POST" action="{{ route('admin.blog.publish', ['post' => $post->id]) }}">
                                            @csrf
                                            <button type="submit" class="text-[11.5px] font-bold text-brand">{{ __('blog.panel.publish_now') }}</button>
                                        </form>
                                    @endunless
                                @endcan
                                @if ($post->deleted_at !== null && $admin->can('blog.delete'))
                                    <form method="POST" action="{{ route('admin.blog.restore', ['post' => $post->id]) }}">
                                        @csrf
                                        <button type="submit" class="text-[11.5px] font-bold text-ok">{{ __('blog.panel.restore') }}</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="4" class="px-3 py-4 text-center text-sub">{{ __('blog.panel.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $posts->links() }}
        </div>
    </div>
@endsection
