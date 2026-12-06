<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ads.panel.preview_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('ads.panel.preview_title') }}</h1>
        {{-- E §۱۱.۴: pending_review is READ-ONLY — the notice belongs to that status alone --}}
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        @if ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_PENDING_REVIEW)
            <p role="status">{{ __('ads.panel.pending_notice') }}</p>
        @endif

        <table border="1">
            <tbody>
            <tr><th>{{ __('ads.field.brand') }}</th><td>{{ $ad->brand_id }}</td></tr>
            <tr><th>{{ __('ads.field.model') }}</th><td>{{ $ad->model_id }}</td></tr>
            <tr><th>{{ __('ads.field.year') }}</th><td>{{ $ad->year }} ({{ __('ads.enum.'.$ad->year_calendar) }})</td></tr>
            <tr><th>{{ __('ads.field.condition') }}</th><td>{{ __('ads.enum.'.$ad->condition) }}</td></tr>
            <tr><th>{{ __('ads.field.city') }}</th><td>{{ $ad->city_id }}</td></tr>
            <tr><th>{{ __('ads.field.mileage') }}</th><td>{{ $ad->mileage }}</td></tr>
            <tr><th>{{ __('ads.field.fuel_type') }}</th><td>{{ __('ads.enum.'.$ad->fuel_type) }}</td></tr>
            <tr><th>{{ __('ads.field.gearbox') }}</th><td>{{ __('ads.enum.'.$ad->gearbox) }}</td></tr>
            <tr><th>{{ __('ads.field.body_condition') }}</th><td>{{ $ad->body_condition === null ? '—' : __('ads.enum.'.$ad->body_condition) }}</td></tr>
            <tr><th>{{ __('ads.field.sale_type') }}</th><td>{{ __('ads.enum.'.$ad->sale_type) }}</td></tr>
            <tr><th>{{ __('ads.field.price') }}</th><td>{{ $ad->price }}</td></tr>
            <tr><th>{{ __('ads.field.description') }}</th><td>{{ $ad->description }}</td></tr>
            </tbody>
        </table>

        <p><small>{{ __('ads.panel.review_mode') }}: {{ $ad->review_mode === 'manual' ? __('ads.enum.manual') : __('ads.enum.auto') }}</small></p>

        {{-- E §9 (S5): the pictures — manageable only while the ad is draft/rejected/active --}}
        @include('panel.ads._images')

        {{-- E §8.1: the rejected ad carries the PUBLIC reason (never the internal one) --}}
        @if ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_REJECTED && $ad->reject_reason_public)
            <section>
                <p>{{ $ad->reject_reason_public }}</p>
            </section>
        @endif

        {{-- E §8.2/§8.3 (S7): renew the EXPIRED ad (T7) and bump the ACTIVE
             one — the documented button home is the J list row; until that
             list exists the preview page hosts them --}}
        @php
            $canRenew = $ad->status === \App\Modules\Ads\Models\Ad::STATUS_EXPIRED;
            $canBump = $ad->status === \App\Modules\Ads\Models\Ad::STATUS_ACTIVE;
        @endphp

        @if ($canRenew || $canBump)
            <section>
                @if ($canRenew)
                    <form method="POST" action="{{ route('panel.ads.renew', $ad->id) }}">
                        @csrf
                        <button type="submit">{{ __('ads.panel.renew') }}</button>
                    </form>
                @endif
                @if ($canBump)
                    <form method="POST" action="{{ route('panel.ads.bump', $ad->id) }}">
                        @csrf
                        <button type="submit">{{ __('ads.panel.bump') }}</button>
                    </form>
                @endif
            </section>
        @endif

        {{-- E §8.4 (S6): take the ad off the market — sold (T8: active/expired)
             and the soft delete (T9: the five writable states; the confirm text
             is the documented «حذف آگهی قابل بازگشت نیست»). sold/deleted/suspended
             keep NO actions here. --}}
        @php
            $canMarkSold = in_array($ad->status, [\App\Modules\Ads\Models\Ad::STATUS_ACTIVE, \App\Modules\Ads\Models\Ad::STATUS_EXPIRED], true);
            $canDelete = ! in_array($ad->status, [\App\Modules\Ads\Models\Ad::STATUS_SOLD, \App\Modules\Ads\Models\Ad::STATUS_DELETED, \App\Modules\Ads\Models\Ad::STATUS_SUSPENDED], true);
        @endphp

        @if ($canMarkSold || $canDelete)
            <section>
                @if ($canMarkSold)
                    <form method="POST" action="{{ route('panel.ads.mark_sold', $ad->id) }}">
                        @csrf
                        <button type="submit">{{ __('ads.panel.mark_sold') }}</button>
                    </form>
                @endif
                @if ($canDelete)
                    <form method="POST" action="{{ route('panel.ads.destroy', $ad->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="{{ __('ads.panel.delete_warning') }}">{{ __('ads.panel.delete_ad') }}</button>
                        <small>{{ __('ads.panel.delete_warning') }}</small>
                    </form>
                @endif
            </section>
        @endif
    </main>
</body>
</html>
