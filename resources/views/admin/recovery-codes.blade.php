@extends('layouts.admin')

@section('title', __('admin.2fa.recovery_title'))

@section('content')
    {{-- §21 — the one-time recovery codes, shown once --}}
    <div class="page-enter grid min-h-dvh place-items-center px-6">
        <div class="w-full max-w-[360px]">
            <div class="rounded-2xl bg-paper px-4 pt-[15px] pb-[15px] shadow-card">
                <h1 class="py-[9px] text-[15px] font-bold">{{ __('admin.2fa.recovery_title') }}</h1>
                <p class="py-[9px] text-[12.5px] leading-6 text-sub">{{ __('admin.2fa.recovery_note') }}</p>

                <ul class="grid grid-cols-2 gap-2">
                    @foreach ($codes as $code)
                        <li class="rounded-xl bg-field p-2.5 text-center text-[13px] font-bold tnum text-ink"><code>{{ $code }}</code></li>
                    @endforeach
                </ul>

                <a href="{{ route('admin.home') }}" data-haptic="6"
                   class="mt-4 grid h-[42px] w-full place-items-center rounded-full bg-brand text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('admin.2fa.dashboard_link') }}
                </a>
            </div>
        </div>
    </div>
@endsection
