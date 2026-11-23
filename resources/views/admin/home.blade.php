<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.home.title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.home.title') }}</h1>
        <p>{{ __('admin.home.welcome', ['name' => $admin->name]) }}</p>
        <p><small>نقش‌ها: {{ implode('، ', $roles) }}</small></p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <p>{{ __('admin.home.note') }}</p>

        @if ($admin->must_change_password)
            <p><a href="{{ route('admin.password.form') }}">{{ __('admin.password.title') }}</a></p>
        @endif

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">خروج</button>
        </form>
    </main>
</body>
</html>
