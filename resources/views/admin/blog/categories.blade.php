@extends('layouts.admin')

@section('title', __('blog.panel.categories_title'))

@section('adminbar')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.blog') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('blog.panel.list_title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('blog.panel.categories_title') }}</h1>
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

        {{-- the create form --}}
        <form method="POST" action="{{ route('admin.blog.categories.store') }}"
              class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            @csrf
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.category_name') }}</p>
                <x-input2 name="name" type="text" required maxlength="120"/>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.category_description') }}</p>
                <x-input2 name="description" type="text" maxlength="500"/>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('blog.panel.category_add') }}</x-btn>
            </div>
        </form>

        {{-- the list --}}
        <div class="mt-3 overflow-x-auto rounded-2xl bg-paper shadow-card">
            <table class="w-full min-w-[560px] text-[12.5px]">
                <thead>
                <tr class="bg-field text-[11.5px] text-sub">
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.category_name') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.column_status') }}</th>
                    <th class="px-3 py-2.5 text-right font-semibold">{{ __('blog.panel.column_actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($categories as $category)
                    <tr class="border-t border-line/60">
                        <td class="px-3 py-2.5">
                            <span class="font-bold">{{ $category->name }}</span>
                            @if (($category->description ?? '') !== '')
                                <br><small class="text-[11px] text-sub">{{ $category->description }}</small>
                            @endif
                        </td>
                        <td class="px-3 py-2.5">
                            <x-bdg :tone="$category->is_active ? 'new' : 'off'">
                                {{ $category->is_active ? __('blog.panel.category_active') : __('blog.panel.category_inactive') }}
                            </x-bdg>
                        </td>
                        <td class="px-3 py-2.5">
                            <form method="POST" action="{{ route('admin.blog.categories.toggle', ['category' => $category->id]) }}">
                                @csrf
                                <button type="submit" class="text-[11.5px] font-bold text-brand">{{ __('blog.panel.category_toggle') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr class="border-t border-line/60"><td colspan="3" class="px-3 py-4 text-center text-sub">{{ __('blog.panel.empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
