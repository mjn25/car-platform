@extends('layouts.app')

@section('title', __('panel.ads_title').' — '.__('public.home_title'))

@section('content')
    @php
        use App\Modules\Ads\Support\ImageStorage;
        use App\Modules\Core\Support\Numbers\FaDigits as F;
        $tabs = ['active', 'pending', 'rejected', 'draft', 'archive'];
        $labels = [
            'active' => __('panel.tabs.active'), 'pending' => __('panel.tabs.pending'),
            'rejected' => __('panel.tabs.rejected'), 'draft' => __('panel.tabs.draft'), 'archive' => __('panel.tabs.archive'),
        ];
        $countsFor = fn (string $key): int => match ($key) {
            'active' => $counts['active'], 'pending' => $counts['pending_review'],
            'rejected' => $counts['rejected'], 'draft' => $counts['draft'],
            'archive' => $counts['expired'] + $counts['sold'] + $counts['deleted'] + $counts['suspended'],
        };
    @endphp
    <x-page-header title="{{ __('panel.ads_title') }}" backUrl="{{ route('panel.home') }}"/>

    <div class="page-enter px-4 pb-5 pt-3">
        {{-- the status tabs --}}
        <div class="no-scrollbar flex gap-1.5 overflow-x-auto pb-3">
            @foreach ($tabs as $key)
                <x-chip :active="$tab === $key" :href="route('panel.ads.index', ['tab' => $key])">
                    {{ $labels[$key] }} ({{ F::plain($countsFor($key)) }})
                </x-chip>
            @endforeach
        </div>

        {{-- the title search (GET, keeps the tab) --}}
        <form method="GET" action="{{ route('panel.ads.index') }}" class="mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex gap-2">
                <label class="flex h-[42px] flex-1 items-center gap-2 rounded-full bg-field px-4">
                    <x-icon name="XSearch" class="size-4 shrink-0 text-sub"/>
                    <input type="search" name="q" value="{{ $needle }}" placeholder="{{ __('panel.search_title') }}"
                           class="h-full w-full bg-transparent text-[14px] text-ink outline-none placeholder:text-sub">
                </label>
                <x-btn type="submit" size="md">{{ __('panel.search_btn') }}</x-btn>
            </div>
        </form>

        @forelse ($ads as $ad)
            @php($first = $ad->images->first())
            @php($thumb = $first !== null ? ImageStorage::url((string) $first->path_thumb) : null)
            @php($showUrl = url('/ads/'.$ad->id.'-'.(string) $ad->slug))
            @php($editUrl = route('panel.ads.edit', $ad->id))
            @php($statsUrl = route('panel.ads.stats', $ad->id))

            @if ($tab === 'archive')
                <x-ad-row :title="$ad->title" :thumb="$thumb" :href="$showUrl"
                          :badge="['tone' => $ad->status === 'suspended' ? 'bad' : 'off', 'label' => __('panel.archive_status.'.$ad->status)]"
                          class="mb-2.5">
                    @if ($ad->status === 'suspended' && $ad->reject_reason_public)
                        <x-slot:sub>{{ __('panel.suspended_note', ['reason' => $ad->reject_reason_public]) }}</x-slot:sub>
                    @endif
                    <x-slot:actions>
                        @if ($ad->status === 'expired')
                            <form method="POST" action="{{ route('panel.ads.renew', $ad->id) }}">@csrf
                                <button type="submit" data-haptic="6" title="{{ __('panel.renew') }}"
                                        class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                                    <x-icon name="RefreshCw" class="size-4"/>
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('panel.ads.duplicate', $ad->id) }}">@csrf
                            <button type="submit" data-haptic="6" title="{{ __('panel.duplicate') }}"
                                    class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                                <x-icon name="Copy" class="size-4"/>
                            </button>
                        </form>
                    </x-slot:actions>
                </x-ad-row>
            @elseif ($ad->status === 'pending_review')
                <x-ad-row :title="$ad->title" :thumb="$thumb" :href="$showUrl"
                          :badge="['tone' => 'warn', 'label' => __('panel.tabs.pending')]"
                          :meta="__('panel.submitted_at', ['time' => $ad->submitted_at?->setTimezone('Asia/Tehran')->format('Y-m-d H:i')])"
                          class="mb-2.5">
                    <x-slot:sub>{{ __('panel.pending_note') }}</x-slot:sub>
                    <x-slot:actions>
                        <form method="POST" action="{{ route('panel.ads.destroy', $ad->id) }}">@csrf
                            <button type="submit" data-haptic="6" title="{{ __('panel.delete') }}"
                                    class="grid size-8 place-items-center rounded-lg bg-field text-brand active:scale-95">
                                <x-icon name="Trash2" class="size-4"/>
                            </button>
                        </form>
                    </x-slot:actions>
                </x-ad-row>
            @elseif ($ad->status === 'rejected')
                <x-ad-row :title="$ad->title" :thumb="$thumb" :href="$showUrl"
                          :badge="['tone' => 'bad', 'label' => __('panel.tabs.rejected')]" class="mb-2.5">
                    <x-slot:sub>{{ $ad->reject_reason_public }}</x-slot:sub>
                    <x-slot:actions>
                        <a href="{{ $editUrl }}" data-haptic="5" title="{{ __('panel.edit_resend') }}"
                           class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                            <x-icon name="Pencil" class="size-4"/>
                        </a>
                    </x-slot:actions>
                </x-ad-row>
            @elseif ($ad->status === 'draft')
                <x-ad-row :title="$ad->title" :thumb="$thumb" :href="$showUrl"
                          :badge="['tone' => 'plain', 'label' => __('panel.tabs.draft')]" class="mb-2.5">
                    <x-slot:actions>
                        <a href="{{ $editUrl }}" data-haptic="5" title="{{ __('panel.continue_submit') }}"
                           class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                            <x-icon name="Pencil" class="size-4"/>
                        </a>
                        <form method="POST" action="{{ route('panel.ads.destroy', $ad->id) }}">@csrf
                            <button type="submit" data-haptic="6" title="{{ __('panel.delete') }}"
                                    class="grid size-8 place-items-center rounded-lg bg-field text-brand active:scale-95">
                                <x-icon name="Trash2" class="size-4"/>
                            </button>
                        </form>
                    </x-slot:actions>
                </x-ad-row>
            @else
                <x-ad-row :title="$ad->title" :thumb="$thumb" :href="$showUrl" :priceType="$ad->price_type" :price="$ad->price"
                          :badge="['tone' => 'new', 'label' => __('panel.tabs.active')]"
                          :meta="($cityNames->get($ad->city_id) ?? '').' — '.__('public.row_year').' '.F::plain((int) $ad->year)
                              .($ad->expires_at !== null ? ' — '.__('panel.expires_in_days', ['n' => F::plain(max(0, (int) now()->diffInDays($ad->expires_at)))]) : '')"
                          class="mb-2.5">
                    <x-slot:actions>
                        <a href="{{ $statsUrl }}" data-haptic="5" title="{{ __('panel.stats_link') }}"
                           class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                            <x-icon name="Zap" class="size-4"/>
                        </a>
                        <a href="{{ $showUrl }}" data-haptic="5" title="{{ __('panel.view') }}"
                           class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                            <x-icon name="Eye" class="size-4"/>
                        </a>
                        <a href="{{ $editUrl }}" data-haptic="5" title="{{ __('panel.edit') }}"
                           class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                            <x-icon name="Pencil" class="size-4"/>
                        </a>
                        <form method="POST" action="{{ route('panel.ads.bump', $ad->id) }}">@csrf
                            <button type="submit" data-haptic="6" title="{{ __('panel.bump') }}"
                                    class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                                <x-icon name="ArrowRight" class="size-4"/>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('panel.ads.mark_sold', $ad->id) }}">@csrf
                            <button type="submit" data-haptic="6" title="{{ __('panel.mark_sold') }}"
                                    class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                                <x-icon name="DollarSign" class="size-4"/>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('panel.ads.destroy', $ad->id) }}">@csrf
                            <button type="submit" data-haptic="6" title="{{ __('panel.delete') }}"
                                    class="grid size-8 place-items-center rounded-lg bg-field text-brand active:scale-95">
                                <x-icon name="Trash2" class="size-4"/>
                            </button>
                        </form>
                    </x-slot:actions>
                </x-ad-row>
            @endif
        @empty
            <div class="py-14 text-center">
                <x-icon name="CarFront" class="mx-auto size-14 text-dim" strokeWidth="1.2"/>
                <p class="mt-3 text-[14px] text-dim">{{ __('panel.empty_tab') }}</p>
            </div>
        @endforelse

        <div class="mt-4">
            {{ $ads->links() }}
        </div>
    </div>

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('panel.home')],
        ['icon' => 'CarFront', 'label' => __('panel.ads_table'), 'url' => route('panel.ads.index'), 'active' => request()->routeIs('panel.ads.index')],
        ['icon' => 'MoreHorizontal', 'label' => __('panel.messages'), 'url' => route('panel.messages')],
    ]"/>
@endsection
