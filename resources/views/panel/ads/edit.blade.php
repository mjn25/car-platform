<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ads.panel.edit_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('ads.panel.edit_title') }}</h1>
        {{-- E §۶.۳: draft save is SOFT validation; full checks run at submit --}}
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('panel.ads.update', $ad->id) }}">
            @csrf
            @method('PUT')
            {{-- E §8.1 step 1: the form's row_version against the database --}}
            <input type="hidden" name="row_version" value="{{ $ad->row_version }}">
            @if ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_ACTIVE)
                <p role="status"><small>{{ __('ads.panel.edit_hint_active') }}</small></p>
            @endif

            <label>{{ __('ads.field.brand') }}
                <input name="brand_id" type="number" min="1" value="{{ $ad->brand_id }}" @disabled(in_array('brand_id', $lockedFields))>
            </label>
            <label>{{ __('ads.field.model') }}
                <input name="model_id" type="number" min="1" value="{{ $ad->model_id }}" @disabled(in_array('model_id', $lockedFields))>
            </label>
            <label>{{ __('ads.field.trim') }}
                <input name="trim_id" type="number" min="1" value="{{ $ad->trim_id }}" @disabled(in_array('trim_id', $lockedFields))>
            </label>
            <label>{{ __('ads.field.year_calendar') }}
                <select name="year_calendar" @disabled(in_array('year_calendar', $lockedFields))>
                    @foreach (\App\Modules\Ads\Models\Ad::CALENDARS as $calendar)
                        <option value="{{ $calendar }}" @if ((string) $ad->year_calendar === $calendar) selected @endif>{{ __('ads.enum.'.$calendar) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.year') }}
                <input name="year" type="number" min="1340" value="{{ $ad->year }}" @disabled(in_array('year', $lockedFields))>
            </label>
            <label>{{ __('ads.field.condition') }}
                <select name="condition" @disabled(in_array('condition', $lockedFields))>
                    @foreach (\App\Modules\Ads\Models\Ad::CONDITIONS as $condition)
                        <option value="{{ $condition }}" @if ((string) $ad->condition === $condition) selected @endif>{{ __('ads.enum.'.$condition) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.city') }}
                <input name="city_id" type="number" min="1" value="{{ $ad->city_id }}">
            </label>
            <label>{{ __('ads.field.mileage') }}
                <input name="mileage" type="number" min="0" value="{{ $ad->mileage }}">
            </label>
            <label>{{ __('ads.field.color') }}
                <input name="color_id" type="number" min="1" value="{{ $ad->color_id }}">
            </label>
            <label>{{ __('ads.field.fuel_type') }}
                <select name="fuel_type">
                    @foreach (\App\Modules\Ads\Models\Ad::FUEL_TYPES as $fuel)
                        <option value="{{ $fuel }}" @if ((string) $ad->fuel_type === $fuel) selected @endif>{{ __('ads.enum.'.$fuel) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.gearbox') }}
                <select name="gearbox">
                    @foreach (\App\Modules\Ads\Models\Ad::GEARBOXES as $gearbox)
                        <option value="{{ $gearbox }}" @if ((string) $ad->gearbox === $gearbox) selected @endif>{{ __('ads.enum.'.$gearbox) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.body_condition') }}
                <select name="body_condition">
                    <option value="">—</option>
                    @foreach (\App\Modules\Ads\Models\Ad::BODY_CONDITIONS as $body)
                        <option value="{{ $body }}" @if ((string) $ad->body_condition === $body) selected @endif>{{ __('ads.enum.'.$body) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.sale_type') }}
                <select name="sale_type">
                    @foreach (\App\Modules\Ads\Models\Ad::SALE_TYPES as $sale)
                        <option value="{{ $sale }}" @if ((string) $ad->sale_type === $sale) selected @endif>{{ __('ads.enum.'.$sale) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.price_type') }}
                <select name="price_type">
                    @foreach (\App\Modules\Ads\Models\Ad::PRICE_TYPES as $priceType)
                        <option value="{{ $priceType }}" @if ((string) $ad->price_type === $priceType) selected @endif>{{ __('ads.enum.'.$priceType) }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ __('ads.field.price') }}
                <input name="price" type="number" min="0" value="{{ $ad->price }}">
            </label>
            <label>{{ __('ads.field.down_payment') }}
                <input name="down_payment" type="number" min="0" value="{{ $ad->down_payment }}">
            </label>
            <label>{{ __('ads.field.installment_count') }}
                <input name="installment_count" type="number" min="0" max="120" value="{{ $ad->installment_count }}">
            </label>
            <label>{{ __('ads.field.installment_amount') }}
                <input name="installment_amount" type="number" min="0" value="{{ $ad->installment_amount }}">
            </label>
            <label>{{ __('ads.field.description') }}
                <textarea name="description" rows="6" maxlength="5000">{{ $ad->description }}</textarea>
            </label>

            <p><small>{{ __('ads.field.contact_snapshot') }}: {{ \App\Modules\Core\Support\Phone::mask($ad->contact_phone) }}</small></p>

            @if ($ad->status === \App\Modules\Ads\Models\Ad::STATUS_DRAFT)
                <button type="submit">{{ __('ads.panel.save_draft') }}</button>
            @else
                <button type="submit">{{ __('ads.panel.save_changes') }}</button>
            @endif
        </form>

        {{-- E §9 (S5): the pictures of the draft — upload before submitting --}}
        @include('panel.ads._images')

        {{-- E §۶.۲: submit runs the FULL pipeline; the ad then waits for review --}}
        <form method="POST" action="{{ route('panel.ads.submit', $ad->id) }}">
            @csrf
            <button type="submit">{{ __('ads.panel.submit') }}</button>
        </form>
    </main>
</body>
</html>
