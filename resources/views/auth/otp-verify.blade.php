<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تأیید کد</title>
</head>
<body>
    <main>
        <h1>تأیید کد پیامک‌شده</h1>
        <p>کد ۶ رقمی به شماره <strong>{{ $maskedPhone }}</strong> ارسال شد.</p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('auth.otp.verify') }}">
            @csrf
            <label for="code">کد تأیید</label>
            <input id="code" name="code" type="text" inputmode="numeric" maxlength="10" autocomplete="one-time-code" required>
            <button type="submit">تأیید و ادامه</button>
        </form>

        <p><a href="{{ route('login') }}">ویرایش شماره یا دریافت کد جدید</a></p>
    </main>
</body>
</html>
