<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ورود داشبورد</title>
</head>
<body>
    <main>
        <h1>ورود به داشبورد مدیریتی</h1>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.login') }}">
            @csrf
            <label for="email">ایمیل</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>

            <label for="password">رمز</label>
            <input id="password" name="password" type="password" required>

            <button type="submit">ورود</button>
        </form>
    </main>
</body>
</html>
