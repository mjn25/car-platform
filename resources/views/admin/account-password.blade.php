<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تغییر رمز</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.password.title') }}</h1>
        @if ($admin->must_change_password)
            <p role="status">{{ __('admin.password.must_change_notice') }}</p>
        @endif

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.password.update') }}">
            @csrf
            <label for="current_password">{{ __('admin.password.current_label') }}</label>
            <input id="current_password" name="current_password" type="password" required>

            <label for="new_password">{{ __('admin.password.new_label') }}</label>
            <input id="new_password" name="new_password" type="password" required>

            <label for="new_password_confirmation">تکرار رمز جدید</label>
            <input id="new_password_confirmation" name="new_password_confirmation" type="password" required>

            <button type="submit">ذخیره</button>
        </form>
    </main>
</body>
</html>
