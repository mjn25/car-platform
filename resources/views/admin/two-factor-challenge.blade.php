<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تأیید دومرحله‌ای</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.2fa.challenge_title') }}</h1>
        <p>{{ __('admin.2fa.challenge_intro') }}</p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.2fa.challenge') }}">
            @csrf
            <label for="code">{{ __('admin.2fa.code_label') }}</label>
            <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code">

            <label for="recovery_code">{{ __('admin.2fa.recovery_label') }}</label>
            <input id="recovery_code" name="recovery_code" type="text">

            <button type="submit">تأیید</button>
        </form>
    </main>
</body>
</html>
