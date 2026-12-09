@extends('layouts.app')

@section('title', __('panel.showroom_ads_title').' — '.__('public.home_title'))

@section('content')
    @php
        use App\Modules\Ads\Support\ImageStorage;
        use App\Modules\Core\Support\Numbers\FaDigits as F;
        $statuses = ['active', 'pending_review', 'rejected', 'draft', 'expired', 'sold', 'deleted', 'suspended'];
    @endphp
    <x-page-header title="{{ __('panel.showroom_ads_title') }}" backUrl="{{ route('showroom.home') }}"/>

    <div class="page-enter px-4 pb-5 pt-3">
        <div class="mb-3 flex gap-1.5">
            <x-chip :active="$tab === 'current'" :href="route('showroom.ads.index')">{{ __('panel.tab_current') }}</x-chip>
            <x-chip :active="$tab === 'archive'" :href="route('showroom.ads.index', ['tab' => 'archive'])">{{ __('panel.tab_archive_note') }}</x-chip>
        </div>

        {{-- the filter form (GET, keeps the tab) --}}
        <form method="GET" action="{{ route('showroom.ads.index') }}" class="mb-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="grid grid-cols-1 gap-2">
                <label class="flex h-[42px] items-center gap-2 rounded-full bg-field px-4">
                    <x-icon name="XSearch" class="size-4 shrink-0 text-sub"/>
                    <input type="search" name="q" value="{{ $needle }}" placeholder="{{ __('panel.search_title2') }}"
                           class="h-full w-full bg-transparent text-[14px] text-ink outline-none placeholder:text-sub">
                </label>
                <div class="flex gap-2">
                    <select name="status" class="h-[42px] flex-1 rounded-md2 border border-line bg-field px-3 text-[13px] text-ink outline-none">
                        <option value="">{{ __('panel.status_any') }}</option>
                        @foreach ($statuses as $key)
                            <option value="{{ $key }}" @selected($status === $key)>{{ __('panel.statuses.'.$key) }}</option>
                        @endforeach
                    </select>
                    <x-btn type="submit">{{ __('panel.apply') }}</x-btn>
                    <a href="{{ route('showroom.ads.create') }}" data-haptic="6"
                       class="flex h-[42px] items-center rounded-full bg-brand px-4 text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                        {{ __('panel.create_ad') }}
                    </a>
                </div>
            </div>
        </form>

        {{-- the bulk summary --}}
        @if (is_array($summary) || $summary instanceof \Illuminate\Contracts\Support\Arrayable)
            <div class="mb-3 rounded-card bg-paper p-3 text-[13px] leading-6 shadow-card">
                {{ __('panel.bulk.summary', ['ok' => F::plain($summary['ok'] ?? 0), 'fail' => F::plain($summary['fail'] ?? 0)]) }}
                @foreach (($summary['results'] ?? []) as $r)
                    <span class="ms-2 inline-block {{ $r['ok'] ? 'text-ok' : 'text-brand' }}">#{{ F::plain($r['id']) }}: {{ $r['message'] }}</span>
                @endforeach
            </div>
        @endif

        {{-- the bulk operations table (checkbox rows need the grid — §24-styled) --}}
        <form method="POST" action="{{ route('showroom.ads.bulk', ['action' => 'mark-sold']) }}" id="bulk-form">
            @csrf
            <div class="mb-2.5 flex flex-wrap gap-2">
                <x-btn type="submit" size="sm">{{ __('panel.bulk_sold') }}</x-btn>
                <button type="submit" formaction="{{ route('showroom.ads.bulk', ['action' => 'bump']) }}"
                        class="inline-flex h-9 items-center rounded-full bg-brand px-3.5 text-[12.5px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('panel.bulk_bump') }}
                </button>
                <button type="submit" formaction="{{ route('showroom.ads.bulk', ['action' => 'renew']) }}"
                        class="inline-flex h-9 items-center rounded-full bg-brand px-3.5 text-[12.5px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('panel.bulk_renew') }}
                </button>
                <button type="submit" formaction="{{ route('showroom.ads.bulk', ['action' => 'delete']) }}"
                        class="inline-flex h-9 items-center rounded-full bg-destructive px-3.5 text-[12.5px] font-medium text-onbrand active:bg-destructive/90">
                    {{ __('panel.bulk_delete') }}
                </button>
                <input type="text" name="confirm" placeholder="{{ __('panel.bulk.confirm_word') }}"
                       class="h-9 w-[130px] rounded-full border border-line bg-field px-3 text-[12.5px] text-ink outline-none placeholder:text-sub">
            </div>
            <div class="overflow-x-auto rounded-card bg-paper shadow-card">
                <table class="w-full border-collapse text-[12.5px]">
                    <thead>
                        <tr class="border-b border-line bg-field text-[11px] text-sub">
                            <th class="w-8 p-2"></th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_image') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_title') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_year') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_price') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_status') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_city') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_stats') }}</th>
                            <th class="p-2 text-start font-medium">{{ __('panel.th_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($ads as $ad)
                        @php($first = $ad->images->first())
                        <tr class="border-b border-line/60 last:border-b-0" data-ad-row="{{ $ad->id }}">
                            <td class="p-2"><input type="checkbox" name="ids[]" value="{{ $ad->id }}" class="size-4 accent-black"></td>
                            <td class="p-2">@if ($first !== null)<img src="{{ ImageStorage::url((string) $first->path_thumb) }}" alt="" class="w-14 rounded-lg">@endif</td>
                            <td class="max-w-[160px] truncate p-2 font-medium">{{ $ad->title }}</td>
                            <td class="p-2 tnum">{{ F::plain((int) $ad->year) }}</td>
                            <td class="p-2 tnum">{{ $ad->price_type === 'fixed' ? F::format((float) $ad->price) : ($ad->price_type === 'negotiable' ? __('public.price_negotiable') : __('public.price_contact')) }}</td>
                            <td class="p-2">
                                <x-bdg :tone="['active' => 'new', 'pending_review' => 'warn', 'rejected' => 'bad', 'suspended' => 'bad'][$ad->status] ?? 'plain'">
                                    {{ __('panel.statuses.'.$ad->status) }}
                                </x-bdg>
                                @if ($ad->status === 'suspended' && $ad->reject_reason_public)
                                    <div class="mt-1 text-[11px] text-sub">{{ $ad->reject_reason_public }}</div>
                                @endif
                            </td>
                            <td class="p-2">{{ $cityNames->get($ad->city_id) }}</td>
                            <td class="p-2 text-dim">{{ __('panel.stats_pending') }}</td>
                            <td class="p-2">
                                <div class="flex items-center gap-1.5">
                                    @if ($ad->status === 'active' || $ad->status === 'draft' || $ad->status === 'rejected')
                                        <a href="{{ route('panel.ads.edit', $ad->id) }}" data-haptic="5"
                                           class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                                            <x-icon name="Pencil" class="size-4"/>
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('panel.ads.duplicate', $ad->id) }}">@csrf
                                        <button type="submit" data-haptic="6" title="{{ __('panel.duplicate') }}"
                                                class="grid size-8 place-items-center rounded-lg bg-field text-sub active:scale-95">
                                            <x-icon name="Copy" class="size-4"/>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-6 text-center text-dim">{{ __('panel.empty_list') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </form>
        <p class="mt-3 text-[11.5px] leading-6 text-dim">{{ __('panel.bulk_note') }}</p>
        <div class="mt-2">
            {{ $ads->links() }}
        </div>
    </div>

    <div class="h-[68px]"></div>
    <x-navbar :items="[
        ['icon' => 'XHome', 'label' => __('public.home_nav'), 'url' => route('showroom.home')],
        ['icon' => 'CarFront', 'label' => __('panel.ads_table'), 'url' => route('showroom.ads.index'), 'active' => request()->routeIs('showroom.ads.index')],
        ['icon' => 'Plus', 'label' => __('panel.create_ad'), 'url' => route('showroom.ads.create')],
    ]"/>
@endsection
