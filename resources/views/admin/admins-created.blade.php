<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.management.created_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.management.created_title') }}</h1>

        {{-- C-T29: the temporary password is shown exactly ONCE --}}
        <p role="status">{{ __('admin.management.temp_password_note') }}</p>
        <p><strong><code>{{ $temporaryPassword }}</code></strong></p>
        <p>{{ __('admin.management.created_for', ['name' => $admin->name, 'email' => $admin->email]) }}</p>
        <p><a href="{{ route('admin.admins') }}">{{ __('admin.management.title') }}</a></p>
    </main>
</body>
</html>
