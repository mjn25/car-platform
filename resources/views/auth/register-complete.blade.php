<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تکمیل ثبت‌نام</title>
</head>
<body>
    <main>
        <h1>تکمیل ثبت‌نام</h1>
        <p>شماره موبایل شما تأیید شده است. اطلاعات حساب را تکمیل کنید.</p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('register.complete') }}">
            @csrf
            <label for="name">نام و نام خانوادگی (اختیاری — فقط برای حساب شخصی)</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}">

            <label for="type">نوع حساب</label>
            <select id="type" name="type" required>
                @foreach ($types as $value => $type)
                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $type['label'] }} — {{ $type['desc'] }}</option>
                @endforeach
            </select>
            <p>{{ __('identity.registration.type_mismatch_warning') }}</p>

            <label for="city_id">شناسه شهر (الزامی برای کسب‌وکار؛ اختیاری برای شخصی)</label>
            <input id="city_id" name="city_id" type="number" min="1" value="{{ old('city_id') }}">

            <fieldset>
                <legend>اطلاعات کسب‌وکار — برای نمایشگاه، نمایندگی و واسطه</legend>
                <label for="business_name">نام کسب‌وکار</label>
                <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}">
                <label for="address">آدرس (الزامی برای نمایشگاه و نمایندگی)</label>
                <input id="address" name="address" type="text" value="{{ old('address') }}">
            </fieldset>

            @if ($pending->isNotEmpty())
                <p>نسخه‌های جاری شرایط:</p>
                @foreach ($pending as $doc)
                    <p>{{ $doc->title }} — نسخه {{ $doc->version }}</p>
                    <input type="hidden" name="terms_doc_ids[]" value="{{ $doc->id }}">
                    <input type="hidden" name="terms_version_ids[]" value="{{ $doc->version }}">
                    <input type="hidden" name="terms_sha256s[]" value="{{ $doc->body_sha256 }}">
                @endforeach
                <label>
                    <input type="checkbox" name="accept_terms" value="1" @checked(old('accept_terms'))>
                    شرایط استفاده را می‌پذیرم.
                </label>
                <label>
                    <input type="checkbox" name="accept_privacy" value="1" @checked(old('accept_privacy'))>
                    سیاست حریم خصوصی را می‌پذیرم.
                </label>
            @endif

            <button type="submit">ثبت‌نام</button>
        </form>
    </main>
</body>
</html>
