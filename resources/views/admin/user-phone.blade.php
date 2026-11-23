<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.users.reveal_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.users.reveal_title') }}</h1>
        {{-- the full number is shown here once; the view was logged (C-T17) --}}
        <p><strong><code>{{ $user->phone }}</code></strong></p>
        <p><a href="{{ route('admin.users.file', $user->publicId) }}">{{ __('admin.users.back_to_file') }}</a></p>
    </main>
</body>
</html>
