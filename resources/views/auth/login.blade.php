<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود / ثبت‌نام</title>
</head>
<body>
    <main>
        <h1>ورود / ثبت‌نام</h1>
        <p>برای ورود یا ساخت حساب، شماره موبایل خود را وارد کنید.</p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('auth.otp.send') }}">
            @csrf
            <label for="phone">شماره موبایل</label>
            <input id="phone" name="phone" type="text" inputmode="tel" autocomplete="tel" required>
            <button type="submit">دریافت کد تأیید</button>
        </form>
    </main>
</body>
</html>
