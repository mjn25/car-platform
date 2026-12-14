@extends('layouts.admin')

@section('title', $post === null ? __('blog.panel.create_title') : __('blog.panel.edit_title'))

@section('adminbar')
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.blog') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('blog.panel.list_title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">
            {{ $post === null ? __('blog.panel.create_title') : __('blog.panel.edit_title') }}
        </h1>
        @if ($post !== null && $post->deleted_at === null)
            <a href="{{ route('admin.blog.preview', ['post' => $post->id]) }}" data-haptic="6"
               class="ml-2 grid h-8 place-items-center rounded-full border border-line bg-paper px-3 text-[12px] font-bold text-ink">
                {{ __('blog.panel.preview') }}
            </a>
        @endif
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
        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">
                <ul>
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($post !== null && $post->deleted_at !== null)
            {{-- the deleted post: restore instead of edit --}}
            <div class="rounded-2xl bg-paper p-4 text-center shadow-card">
                <p class="text-[13px] font-bold">{{ __('blog.panel.status_deleted') }}</p>
                @can('blog.delete')
                    <form method="POST" action="{{ route('admin.blog.restore', ['post' => $post->id]) }}" class="mt-3">
                        @csrf
                        <x-btn type="submit" size="md" class="w-full">{{ __('blog.panel.restore') }}</x-btn>
                    </form>
                @endcan
            </div>
        @else
            <form method="POST" @if ($post === null) action="{{ route('admin.blog.store') }}" @else action="{{ route('admin.blog.update', ['post' => $post->id]) }}" @endif
                  enctype="multipart/form-data" class="space-y-4">
                @csrf
                @if ($post !== null)
                    @method('PUT')
                    <input type="hidden" name="row_version" value="{{ $post->row_version }}">
                @endif

                {{-- the content card --}}
                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_title') }}</p>
                        <x-input2 name="title" type="text" :value="old('title', $post?->title ?? '')" required maxlength="180"/>
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_slug') }}</p>
                        <x-input2 name="slug" type="text" :value="old('slug', $post?->slug ?? '')" maxlength="190"
                                  @if ($post?->status === 'published') disabled @endif/>
                        @if ($post?->status === 'published')
                            <input type="hidden" name="slug" value="{{ $post->slug }}">
                            <p class="mt-1.5 text-[11px] leading-5 text-brand">{{ __('blog.panel.seo_slug_note') }}</p>
                        @endif
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_excerpt') }}</p>
                        <textarea name="excerpt" rows="2" maxlength="300"
                                  class="w-full rounded-md2 border-2 border-transparent bg-field p-3 text-[13px] leading-6 text-ink outline-none focus:border-ink">{{ old('excerpt', $post?->excerpt ?? '') }}</textarea>
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_body') }}</p>
                        <textarea name="body_markdown" rows="14" required
                                  class="w-full rounded-md2 border-2 border-transparent bg-field p-3 text-[13px] leading-7 text-ink outline-none focus:border-ink">{{ old('body_markdown', $post?->body_markdown ?? '') }}</textarea>
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_category') }}</p>
                        <select name="category_id"
                                class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                            <option value="">—</option>
                            @foreach ($categories as $category)
                                @if ($category->is_active)
                                    <option value="{{ $category->id }}" @if (old('category_id', $post?->category_id) == $category->id) selected @endif>{{ $category->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- the cover card: the upload rides the hardened ads pipeline --}}
                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_cover') }}</p>
                        <p class="mb-2 text-[11px] leading-5 text-dim">{{ __('blog.panel.field_cover_help') }}</p>
                        @if (($post?->featured_image_path ?? '') !== '')
                            <img src="{{ \App\Modules\Blog\Support\BlogCovers::url($post->featured_image_path) }}"
                                 alt="{{ $post->alt_text ?? '' }}" class="mb-2 aspect-[16/9] w-full rounded-xl object-cover">
                            <label class="mb-2 flex items-center gap-2 text-[12px] text-ink">
                                <input type="checkbox" name="remove_cover" value="1" class="size-4 accent-[#111111]">
                                {{ __('blog.panel.field_cover_remove') }}
                            </label>
                        @endif
                        <input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp"
                               class="w-full rounded-md2 border-2 border-dashed border-line bg-field p-2.5 text-[12px] text-ink file:mr-2 file:rounded-full file:border-0 file:bg-ink file:px-3 file:py-1.5 file:text-[12px] file:text-paper">
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_alt') }}</p>
                        <x-input2 name="alt_text" type="text" :value="old('alt_text', $post?->alt_text ?? '')" maxlength="300"/>
                        <p class="mt-1.5 text-[11px] leading-5 text-dim">{{ __('blog.seo.alt_hint') }}</p>
                    </div>
                </div>

                {{-- the SEO card: all the fields the search engines read --}}
                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <p class="pt-[9px] text-[13.5px] font-bold text-ink">{{ __('blog.panel.seo_section') }}</p>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.seo_title') }}</p>
                        <x-input2 name="seo_title" type="text" :value="old('seo_title', $post?->seo_title ?? '')" maxlength="70"/>
                        <p class="mt-1.5 text-[11px] leading-5 text-dim">{{ __('blog.seo.title_hint') }}</p>
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.seo_description') }}</p>
                        <textarea name="seo_description" rows="2" maxlength="160"
                                  class="w-full rounded-md2 border-2 border-transparent bg-field p-3 text-[13px] leading-6 text-ink outline-none focus:border-ink">{{ old('seo_description', $post?->seo_description ?? '') }}</textarea>
                        <p class="mt-1.5 text-[11px] leading-5 text-dim">{{ __('blog.seo.description_hint') }}</p>
                    </div>
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.seo_canonical') }}</p>
                        <x-input2 name="canonical_url" type="url" :value="old('canonical_url', $post?->canonical_url ?? '')"/>
                        <p class="mt-1.5 text-[11px] leading-5 text-dim">{{ __('blog.seo.canonical_hint') }}</p>
                    </div>
                    <label class="flex items-center gap-2 py-[9px] text-[12.5px] text-ink">
                        <input type="checkbox" name="allow_comments" value="1" @if (old('allow_comments', $post?->allow_comments ?? true)) checked @endif class="size-4 accent-[#111111]">
                        {{ __('blog.panel.field_allow_comments') }}
                    </label>
                </div>

                {{-- the publish card: the intent buttons --}}
                <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                    <p class="pt-[9px] text-[13.5px] font-bold text-ink">{{ __('blog.panel.publish_section') }}</p>
                    @if ($post !== null)
                        <p class="mt-1 text-[11.5px] leading-5 text-sub">
                            {{ __('blog.panel.column_status') }}:
                            <x-bdg :tone="$post->status === 'published' ? 'new' : 'off'">{{ __('blog.panel.status_'.$post->status) }}</x-bdg>
                        </p>
                    @endif
                    <div class="py-[9px]">
                        <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('blog.panel.field_scheduled_at') }}</p>
                        <x-input2 name="scheduled_at" type="datetime-local" :value="old('scheduled_at', $post?->scheduled_at ?? '')"/>
                    </div>

                    <div class="grid grid-cols-1 gap-2 py-[9px] sm:grid-cols-2">
                        <button type="submit" name="intent" value="draft" data-haptic="6"
                                class="h-[42px] rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                            {{ $post === null ? __('blog.panel.save_draft') : __('blog.panel.save_changes') }}
                        </button>
                        @can('blog.publish')
                            <button type="submit" name="intent" value="schedule" data-haptic="6"
                                    class="h-[42px] rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                                {{ __('blog.panel.schedule') }}
                            </button>
                            <button type="submit" name="intent" value="publish" data-haptic="6"
                                    class="h-[42px] rounded-full bg-brand text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                                {{ __('blog.panel.publish_now') }}
                            </button>
                            @if ($post?->status === 'published')
                                <button type="submit" name="intent" value="archive" data-haptic="6"
                                        class="h-[42px] rounded-full border border-line bg-paper text-[13.5px] font-medium text-ink active:bg-field">
                                    {{ __('blog.panel.archive') }}
                                </button>
                            @endif
                        @endcan
                    </div>
                </div>
            </form>

            {{-- the delete + the revision history --}}
            @if ($post !== null)
                @can('blog.delete')
                    <form method="POST" action="{{ route('admin.blog.destroy', ['post' => $post->id]) }}" class="mt-4">
                        @csrf
                        <button type="submit" data-haptic="6"
                                class="h-[42px] w-full rounded-full border border-destructive bg-red-soft text-[13.5px] font-medium text-ink">
                            {{ __('blog.panel.delete') }}
                        </button>
                    </form>
                @endcan

                @if (count($revisions) > 0)
                    <div class="mt-4 rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                        <p class="text-[13px] font-bold text-ink">{{ __('blog.panel.revisions_title') }}</p>
                        <ul class="divide-y divide-line/60">
                            @foreach ($revisions as $revision)
                                <li class="py-2 text-[11.5px] text-sub tnum">
                                    {{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($revision->created_at)) }}
                                    — {{ implode(', ', array_keys(array_filter((array) $revision->snapshot))) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endif
        @endif
    </div>
@endsection
