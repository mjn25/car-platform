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
    </main>
</body>
</html>
