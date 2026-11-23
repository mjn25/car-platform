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
            <label for="name">نام و نام خانوادگی</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required>

            <label for="type">نوع حساب</label>
            <select id="type" name="type" required>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <label for="city_id">شهر (اختیاری برای حساب شخصی)</label>
            <input id="city_id" name="city_id" type="number" min="1" value="{{ old('city_id') }}">

            <fieldset>
                <legend>اطلاعات تجاری — برای نمایشگاه، تاکسی و بروکر الزامی است</legend>
                <label for="name_en">نام (انگلیسی)</label>
                <input id="name_en" name="name_en" type="text" value="{{ old('name_en') }}">
                <label for="address">آدرس دفتر</label>
                <input id="address" name="address" type="text" value="{{ old('address') }}">
                <label for="postal_code">کد پستی</label>
                <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code') }}">
                <label for="registered_date">تاریخ ثبت</label>
                <input id="registered_date" name="registered_date" type="text" value="{{ old('registered_date') }}">
                <label for="registration_number">شماره ثبت</label>
                <input id="registration_number" name="registration_number" type="text" value="{{ old('registration_number') }}">
                <label for="national_id">شناسه ملی</label>
                <input id="national_id" name="national_id" type="text" value="{{ old('national_id') }}">
                <label for="economic_code">کد اقتصادی</label>
                <input id="economic_code" name="economic_code" type="text" value="{{ old('economic_code') }}">
                <label for="landline">تلفن ثابت</label>
                <input id="landline" name="landline" type="text" value="{{ old('landline') }}">
            </fieldset>

            <label>
                <input type="checkbox" name="info_commitment" value="1" @checked(old('info_commitment'))>
                تعهد می‌کنم اطلاعات ثبت‌شده صحیح است.
            </label>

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
                    شرایط استفاده و سیاست حریم خصوصی را می‌پذیرم.
                </label>
            @endif

            <button type="submit">ثبت‌نام</button>
        </form>
    </main>
</body>
</html>
