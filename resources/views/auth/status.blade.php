<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>وضعیت حساب</title>
</head>
<body>
    <main>
        @if ($status === 'banned')
            <h1>دسترسی این حساب مسدود شده است.</h1>
        @else
            <h1>حساب شما موقتاً به حالت تعلیق درآمده است.</h1>
        @endif

        @if (! empty($reason))
            <p>دلیل ثبت‌شده: {{ $reason }}</p>
        @endif

        <p>برای پیگیری با پشتیبانی تماس بگیرید.</p>
    </main>
</body>
</html>
