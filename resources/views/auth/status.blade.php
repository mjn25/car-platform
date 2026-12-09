@extends('layouts.immersive')

@section('title', __('identity.auth.status_title'))

@section('content')
    {{-- DS-08 §21 — the held-account dead end; B-T23 renders this INLINE on
        the verify POST, so the translated heading keeps carrying the pinned
        words and the reason keeps its soft signal block --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="mb-6 grid place-items-center"><x-prozone-logo/></div>

            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">
                    {{ $status === 'banned' ? __('identity.auth.banned_heading') : __('identity.auth.suspended_heading') }}
                </h1>

                @if (! empty($reason))
                    <p class="mx-0 my-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">
                        {{ __('identity.auth.reason_label', ['reason' => $reason]) }}
                    </p>
                @endif

                <p class="py-[9px] text-[12.5px] leading-6 text-dim">{{ __('identity.auth.support_line') }}</p>
            </div>
        </div>
    </div>
@endsection
