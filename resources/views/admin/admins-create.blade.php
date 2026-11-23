<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.management.create_title') }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.management.create_title') }}</h1>
        <p><a href="{{ route('admin.admins') }}">{{ __('admin.management.title') }}</a></p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.admins.store') }}">
            @csrf
            <label for="name">{{ __('admin.management.column_name') }}</label>
            <input id="name" name="name" type="text" required maxlength="80">

            <label for="email">{{ __('admin.management.column_email') }}</label>
            <input id="email" name="email" type="email" required maxlength="190">

            <label for="role">{{ __('admin.management.column_role') }}</label>
            <select id="role" name="role" required>
                @foreach ($roles as $roleKey => $roleLabel)
                    <option value="{{ $roleKey }}">{{ __('admin.roles.'.$roleKey) }}</option>
                @endforeach
            </select>

            <button type="submit">{{ __('admin.management.store_button') }}</button>
        </form>
    </main>
</body>
</html>
