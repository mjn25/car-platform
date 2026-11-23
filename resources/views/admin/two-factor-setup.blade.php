<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ثبت احراز دومرحله‌ای</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.2fa.setup_title') }}</h1>
        <p>{{ __('admin.2fa.setup_intro') }}</p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <p><strong>راز (کد دستی):</strong> <code>{{ $secret }}</code></p>
        <p><small>نشانی otpauth: <code>{{ $uri }}</code></small></p>

        <form method="POST" action="{{ route('admin.2fa.setup') }}">
            @csrf
            <label for="code">{{ __('admin.2fa.code_label') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" required autocomplete="one-time-code">

            <button type="submit">تأیید و فعال‌سازی</button>
        </form>
    </main>
</body>
</html>
