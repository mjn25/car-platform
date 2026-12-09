@extends('layouts.admin')

@section('title', __('admin.ads.list_title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant: back to the dashboard + title --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" aria-label="{{ __('public.back') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.ads.list_title') }}</h1>
        <a href="{{ route('admin.ads.review') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full bg-field text-sub" title="{{ __('admin.ads.review_title') }}">
            <x-icon name="ShieldCheck" class="size-5"/>
        </a>
    </header>
@endsection

@section('content')
    {{-- §24 — the admin ads list: query filters + icon-act rows. The
        moderation/escaping contracts of the E tests are unchanged. --}}
    <div class="page-enter px-4 pt-4 pb-10">
        <form method="GET" action="{{ route('admin.ads') }}"
              class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.filter_status') }}</p>
                <select name="status"
                        class="h-[42px] w-full rounded-md2 border-2 border-transparent bg-field px-4 text-[14px] text-ink outline-none focus:border-ink">
                    <option value="">—</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @if ($filters['status'] === $status) selected @endif>{{ __('admin.ads.status_'.$status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="py-[9px]">
                <p class="mb-2.5 text-[12.5px] font-medium leading-[18px] text-ink">{{ __('admin.ads.filter_search') }}</p>
                <x-input2 name="search" type="text" :value="$filters['search']"/>
            </div>
            <div class="py-[9px]">
                <x-btn type="submit" size="md" class="w-full">{{ __('admin.audit.filter_submit') }}</x-btn>
            </div>
        </form>

        @if ($ads->isEmpty())
            <p class="mt-4 text-center text-[13px] text-sub">{{ __('admin.ads.list_empty') }}</p>
        @else
            <div class="mt-4 space-y-2.5">
                @foreach ($ads as $ad)
                    <x-ad-row :title="$ad->title ?? __('admin.ads.column_title').' —'"
                              :badge="['tone' => ['active' => 'teal', 'pending_review' => 'warn', 'rejected' => 'bad',
                                  'suspended' => 'bad', 'expired' => 'off', 'sold' => 'off', 'deleted' => 'off'][$ad->status] ?? 'plain',
                                  'label' => __('admin.ads.status_'.$ad->status)]"
                              :meta="'#'.$ad->id.' · '.($ad->price !== null ? number_format((float) $ad->price) : '—')"
                              :href="route('admin.ads.show', $ad->id)">
                        <x-slot:actions>
                            <a href="{{ route('admin.ads.show', $ad->id) }}" data-haptic="5" title="{{ __('admin.ads.action_view') }}"
                               class="grid size-8 place-items-center rounded-lg bg-field text-sub">
                                <x-icon name="Eye" class="size-4"/>
                            </a>
                            @if ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_ACTIVE || $ad->status === \App\Modules\Ads\Models\Ad::STATUS_PENDING_REVIEW)
                                <form method="POST" action="{{ route('admin.ads.suspend', $ad->id) }}" onsubmit="return confirm('{{ __('admin.ads.action_suspend') }}')">
                                    @csrf
                                    <input type="hidden" name="reason_public" value="{{ __('admin.ads.action_suspend') }}">
                                    <input type="hidden" name="reason" value="{{ __('admin.ads.action_suspend') }}">
                                    <button type="submit" data-haptic="6" title="{{ __('admin.ads.action_suspend') }}"
                                            class="grid size-8 place-items-center rounded-lg bg-field text-brand">
                                        <x-icon name="Ban" class="size-4"/>
                                    </button>
                                </form>
                            @elseif ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_SUSPENDED)
                                <form method="POST" action="{{ route('admin.ads.unsuspend', $ad->id) }}">
                                    @csrf
                                    <button type="submit" data-haptic="6" title="{{ __('admin.ads.action_unsuspend') }}"
                                            class="grid size-8 place-items-center rounded-lg bg-field text-sub">
                                        <x-icon name="Check" class="size-4"/>
                                    </button>
                                </form>
                            @endif
                        </x-slot:actions>
                    </x-ad-row>
                @endforeach
            </div>
        @endif
    </div>
@endsection
