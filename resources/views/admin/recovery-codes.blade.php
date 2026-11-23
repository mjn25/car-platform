<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>کدهای بازیابی</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.2fa.recovery_title') }}</h1>
        <p>{{ __('admin.2fa.recovery_note') }}</p>

        <ul>
            @foreach ($codes as $code)
                <li><code>{{ $code }}</code></li>
            @endforeach
        </ul>

        <a href="{{ route('admin.home') }}">رفتن به داشبورد</a>
    </main>
</body>
</html>
