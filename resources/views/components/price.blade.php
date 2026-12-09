@props(['mode' => 'compact', 'type' => 'fixed', 'price' => null])

{{-- §14 Price block — one indicator only: usd-mode arrives with the panel
    step; today the toman number (FaDigits) or the no-price labels.
    «توافقی» is not produced by the submit flow (rules E) but a legacy
    row may still carry it, so the mapping keeps it. --}}
@php
    $strong = $mode === 'full' ? 'text-[16px] leading-6' : 'text-[12px] leading-5';
    $unit = $mode === 'full' ? 'text-[12.5px] text-dim' : 'text-[12px] text-ink';
@endphp
<div class="flex items-baseline gap-1">
    @if ($type === 'fixed' && $price !== null)
        <span class="font-bold text-price tnum {{ $strong }}">{{ \App\Modules\Core\Support\Numbers\FaDigits::format($price) }}</span>
        <span class="font-normal {{ $unit }}">{{ __('public.toman') }}</span>
    @elseif ($type === 'negotiable')
        <span class="font-bold text-price {{ $strong }}">{{ __('public.price_negotiable') }}</span>
    @else
        <span class="font-bold text-price {{ $strong }}">{{ __('public.price_contact') }}</span>
    @endif
</div>
