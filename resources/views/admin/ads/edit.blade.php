<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.ads.action_edit') }} #{{ $ad->id }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.ads.action_edit') }} #{{ $ad->id }}</h1>
        <p><a href="{{ route('admin.ads.show', $ad->id) }}">{{ __('admin.ads.title') }}</a></p>
        <p>{{ __('admin.ads.locked_fields_hint') }}</p>

        @if ($errors->any())
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('admin.ads.update', $ad->id) }}">
            @csrf
            @method('PUT')
            <label>{{ __('ads.panel.label_price') }}
                <input name="price" type="number" value="{{ old('price', $ad->price) }}">
            </label>
            <label>کارکرد
                <input name="mileage" type="number" value="{{ old('mileage', $ad->mileage) }}">
            </label>
            @if ($canEditLocked)
                <label>برند
                    <input name="brand_id" type="number" value="{{ old('brand_id', $ad->brand_id) }}">
                </label>
                <label>سال
                    <input name="year" type="number" value="{{ old('year', $ad->year) }}">
                </label>
            @endif
            <label>{{ __('admin.ads.edit_reason_label') }}
                <input name="reason" required>
            </label>
            <input type="hidden" name="row_version" value="{{ $ad->row_version }}">
            <button type="submit">{{ __('ads.panel.save_changes') }}</button>
        </form>
    </main>
</body>
</html>
