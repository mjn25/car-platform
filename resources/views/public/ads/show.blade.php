@extends('layouts.app')

@section('title', $ad['title'].' — '.__('public.home_title'))

@section('meta')
    <link rel="canonical" href="{{ url('/ads/'.$ad['id'].'-'.(string) $ad['slug']) }}">
    <meta name="description" content="{{ mb_substr((string) $ad['description'], 0, 150) }}">
@endsection

@section('content')
    @php
        $metaLabels = [
            'unpainted' => __('public.body_unpainted'), 'painted' => __('public.body_painted'),
        ];
        $fuelLabels = [
            'petrol' => __('public.fuel_petrol'), 'gas' => __('public.fuel_gas'), 'hybrid' => __('public.fuel_hybrid'),
            'diesel' => __('public.fuel_diesel'), 'phev' => __('public.fuel_phev'), 'electric' => __('public.fuel_electric'),
            'bifuel' => __('public.fuel_bifuel'),
        ];
        $gearboxLabels = ['manual' => __('public.gearbox_manual'), 'automatic' => __('public.gearbox_automatic')];
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $ad['title'],
            'description' => mb_substr((string) $ad['description'], 0, 300),
            'image' => collect($ad['images'])->pluck('medium')->all(),
            'brand' => ['@type' => 'Brand', 'name' => $ad['brand']],
            'offers' => ['@type' => 'Offer', 'price' => $ad['price'], 'priceCurrency' => 'IRR'],
        ];
    @endphp
    <script type="application/ld+json">@json($jsonLd)</script>

    {{-- §11 — the details topbar: fixed, back + title. The heart/share pair
        lands with the favorites system (registered deviation). --}}
    <div class="fixed inset-x-0 top-0 z-40 bg-paper">
        <div class="mx-auto flex h-14 max-w-[520px] items-center gap-2 px-3">
            <a href="{{ route('ads.index') }}" data-haptic="6"
               class="grid size-10 shrink-0 place-items-center rounded-full bg-field text-ink active:scale-95"
               aria-label="{{ __('public.details_title') }}">
                <x-icon name="ArrowRight" class="size-5"/>
            </a>
            <h1 class="truncate text-[15px] font-bold">{{ __('public.details_title') }}</h1>
        </div>
    </div>
    <div class="h-14"></div>

    {{-- §15 — the gallery with the lightbox. --}}
    @if (count($ad['images']) > 0)
        <x-gallery :images="$ad['images']" :alt="$ad['title']" id="ad-gallery" class="page-enter"/>
    @endif

    <div class="page-enter space-y-3 px-4 py-4">
        {{-- §16 — the highlights grid. --}}
        <div class="grid grid-cols-4 rounded-card bg-paper p-4 shadow-card">
            <div class="text-center">
                <x-icon name="XCheck" class="mx-auto size-[18px] text-sub" strokeWidth="1.7"/>
                <div class="mt-1.5 text-[12px] font-bold tnum">{{ $ad['year'] !== null ? \App\Modules\Core\Support\Numbers\FaDigits::plain($ad['year']) : '—' }}</div>
                <div class="text-[10px] text-dim">{{ __('public.hl_year') }}</div>
            </div>
            <div class="text-center">
                <x-icon name="XCheck" class="mx-auto size-[18px] text-sub" strokeWidth="1.7"/>
                <div class="mt-1.5 text-[12px] font-bold tnum">{{ $ad['mileage'] !== null ? \App\Modules\Core\Support\Numbers\FaDigits::format($ad['mileage']) : __('public.condition_zero') }}</div>
                <div class="text-[10px] text-dim">{{ __('public.hl_mileage') }}</div>
            </div>
            <div class="text-center">
                <x-icon name="Fuel" class="mx-auto size-[18px] text-sub" strokeWidth="1.7"/>
                <div class="mt-1.5 truncate text-[12px] font-bold">{{ $fuelLabels[$ad['fuel_type']] ?? $ad['fuel_type'] ?? '—' }}</div>
                <div class="text-[10px] text-dim">{{ __('public.hl_fuel') }}</div>
            </div>
            <div class="text-center">
                <x-icon name="XCheck" class="mx-auto size-[18px] text-sub" strokeWidth="1.7"/>
                <div class="mt-1.5 truncate text-[12px] font-bold">{{ $gearboxLabels[$ad['gearbox']] ?? $ad['gearbox'] ?? '—' }}</div>
                <div class="text-[10px] text-dim">{{ __('public.hl_gearbox') }}</div>
            </div>
        </div>

        {{-- §14 — the full price block + the installment line + the state chips. --}}
        <div class="rounded-card bg-paper p-4 shadow-card">
            <x-price mode="full" :type="$ad['price_type']" :price="$ad['price']"/>
            @if ($ad['sale_type'] === 'installment')
                <p class="mt-2 text-[13px] leading-6 text-sub">
                    {{ __('public.down_payment_line', [
                        'amount' => \App\Modules\Core\Support\Numbers\FaDigits::format((float) $ad['down_payment']),
                        'count' => \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $ad['installment_count']),
                        'installment' => \App\Modules\Core\Support\Numbers\FaDigits::format((float) $ad['installment_amount']),
                    ]) }}
                </p>
            @endif
            <div class="mt-3 flex flex-wrap gap-1.5">
                <span class="rounded-md bg-field px-2 py-0.5 text-[11px] font-bold text-sub">{{ $ad['condition'] === 'zero' ? __('public.condition_zero') : __('public.condition_used') }}</span>
                <span class="rounded-md bg-field px-2 py-0.5 text-[11px] font-bold text-sub">{{ $metaLabels[$ad['body_condition']] ?? $ad['body_condition'] ?? __('public.not_entered') }}</span>
            </div>
        </div>

        {{-- §16 — the spec rows. --}}
        <div class="rounded-card bg-paper px-4 shadow-card">
            @foreach ([
                [__('public.row_year'), $ad['year'] !== null ? \App\Modules\Core\Support\Numbers\FaDigits::plain($ad['year']) : null],
                [__('public.row_trim'), $ad['trim']],
                [__('public.row_color'), $ad['color']],
                [__('public.row_body'), $metaLabels[$ad['body_condition']] ?? null],
                [__('public.row_city'), $ad['city']],
                [__('public.row_sale'), $ad['sale_type'] === 'installment' ? __('public.sale_installment') : __('public.sale_cash')],
            ] as $row)
                <div class="flex items-center justify-between gap-3 border-b border-line/60 py-3 text-[13px] last:border-b-0">
                    <span class="text-sub">{{ $row[0] }}</span>
                    <span class="truncate font-bold">{{ $row[1] ?? __('public.not_entered') }}</span>
                </div>
            @endforeach
        </div>

        {{-- §16 — the description. --}}
        <div class="rounded-card bg-paper p-4 shadow-card">
            <div class="flex items-center gap-1.5 border-b border-line/60 pb-2.5">
                <x-icon name="XCheck" class="size-4 text-green" strokeWidth="2.2"/>
                <h2 class="text-[13px] font-bold">{{ __('public.desc_title') }}</h2>
            </div>
            <p class="mt-3 whitespace-pre-line text-[13px] leading-7 text-sub">{{ $ad['description'] }}</p>
        </div>

        {{-- §17 — the seller + the publish date + the phone reveal (N flow). --}}
        <div class="rounded-card bg-paper p-4 shadow-card">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="truncate text-[14px] font-bold">{{ $ad['seller']['display_name'] ?? '—' }}</span>
                        @if ($ad['seller']['is_verified'])
                            <x-verified-badge :label="__('public.verified')"/>
                        @endif
                    </div>
                    <div class="mt-1 flex items-center gap-1.5">
                        <span class="rounded-md bg-field px-2 py-0.5 text-[11px] font-bold text-sub">{{ $ad['seller']['type'] === 'dealer' ? __('public.seller_dealer') : __('public.seller_personal') }}</span>
                        <span class="text-[11px] text-dim">{{ __('public.publish_date') }}: {{ $ad['first_published_at'] ? \App\Modules\Core\Support\Numbers\FaDigits::plain(\Illuminate\Support\Carbon::parse($ad['first_published_at'])->setTimezone('Asia/Tehran')->format('Y/m/d')) : '—' }}</span>
                    </div>
                </div>
                <x-icon name="Phone" class="size-5 shrink-0 text-dim" strokeWidth="1.7"/>
            </div>
            <div class="mt-3">
                <button id="phone-btn" type="button" data-haptic="8"
                        class="flex h-[42px] w-full items-center justify-center rounded-full bg-brand text-[13.5px] font-medium text-onbrand active:bg-brand-pressed">
                    {{ __('stats.show_phone') }}
                </button>
                <strong id="phone-out" class="mt-2 block text-center text-[15px] font-bold bdi"></strong>
            </div>
        </div>
    </div>

    {{-- N §5.1/§6.2 — the view beacon + the phone reveal (the number lives ONLY behind this endpoint) --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
    window.addEventListener('load', function () {
        fetch({{ Js::from(url('/e')) }}, {
            method: 'POST',
            keepalive: true,
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({t: 'view', ids: [{{ (int) $ad['id'] }}]})
        });
        var btn = document.getElementById('phone-btn');
        if (btn) {
            btn.addEventListener('click', function () {
                fetch({{ Js::from(url('/ads/'.$ad['id'].'/phone')) }}, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                }).then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
                  .then(function (data) {
                      document.getElementById('phone-out').textContent = data.phone;
                  })
                  .catch(function (s) {
                      document.getElementById('phone-out').textContent = s === 429
                          ? {{ Js::from(__('stats.phone_limited')) }}
                          : {{ Js::from(__('stats.phone_unavailable')) }};
                  });
            });
        }
    });
    </script>
@endsection
