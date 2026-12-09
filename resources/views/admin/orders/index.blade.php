@extends('layouts.admin')

@section('title', __('admin.orders.title'))

@section('adminbar')
    {{-- §21 header pattern, admin variant --}}
    <header class="sticky top-0 z-30 flex h-12 items-center gap-2 border-b border-line bg-paper px-2">
        <a href="{{ route('admin.home') }}" data-haptic="5"
           class="grid size-9 place-items-center rounded-full text-ink" title="{{ __('admin.home.title') }}">
            <x-icon name="ChevronRight" class="size-5"/>
        </a>
        <h1 class="flex-1 truncate text-[17px] font-bold">{{ __('admin.orders.heading') }}</h1>
    </header>
@endsection

@section('content')
    {{-- the M money orders on the DS language: the FaDigits rendering, the
        status tone map and the re-auth refund form all keep their contracts --}}
    <div class="page-enter px-4 pt-4 pb-10">
        @if (session('status'))<p role="status" class="rounded-2xl bg-green-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('status') }}</p>@endif
        @if (session('error'))<p role="alert" class="mt-3 rounded-2xl bg-red-soft p-3 text-[12.5px] leading-6 text-ink">{{ session('error') }}</p>@endif

        @if (count($orders) === 0)
            <p class="mt-4 text-center text-[13px] text-sub">{{ __('admin.orders.empty') }}</p>
        @endif

        @foreach ($orders as $order)
            @php($statusLabel = __('admin.orders.status_'.$order->status))
            <div class="mt-4 rounded-2xl bg-paper p-4 shadow-card">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[13.5px] font-bold tnum">{{ __('admin.orders.order_label') }} #{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->id) }} — {{ __('admin.orders.user_label') }} {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->user_id) }}</span>
                    <x-bdg tone="{{ $order->status === 'paid' ? 'teal' : (in_array($order->status, ['failed', 'refunded']) ? 'bad' : 'plain') }}">{{ $statusLabel }}</x-bdg>
                    @if ($order->invoice_number !== null)
                        <x-bdg tone="plain">{{ __('admin.orders.invoice_label') }} {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->invoice_number) }}</x-bdg>
                    @endif
                    <x-bdg tone="solid">{{ __('admin.orders.total_label') }}: {{ \App\Modules\Core\Support\Numbers\FaDigits::plain(number_format((int) $order->total_toman)) }} {{ __('admin.orders.toman') }}</x-bdg>
                </div>
                @if ($order->status === 'paid')
                    <form method="post" action="/admin/orders/{{ $order->id }}/refund" class="mt-3 grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                        @csrf
                        <input type="password" name="current_password" placeholder="{{ __('admin.orders.reauth_placeholder') }}" autocomplete="current-password"
                               class="h-9 rounded-md2 border-2 border-transparent bg-field px-3 text-[12.5px] text-ink outline-none focus:border-ink">
                        <input type="text" name="reason" placeholder="{{ __('admin.orders.reason_placeholder') }}" required
                               class="h-9 rounded-md2 border-2 border-transparent bg-field px-3 text-[12.5px] text-ink outline-none focus:border-ink">
                        <button type="submit" data-haptic="6"
                                class="h-9 rounded-full bg-brand px-4 text-[12.5px] font-medium text-onbrand active:bg-brand-pressed">
                            {{ __('admin.orders.refund_button') }}
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endsection
