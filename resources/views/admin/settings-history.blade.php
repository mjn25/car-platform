<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.settings.history_title', ['key' => $key]) }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.settings.history_title', ['key' => $key]) }}</h1>
        <p><a href="{{ route('admin.settings') }}">{{ __('admin.settings.title') }}</a></p>

        <table border="1">
            <thead>
            <tr>
                <th>{{ __('admin.settings.history_column_time') }} (UTC)</th>
                <th>{{ __('admin.settings.history_column_old') }}</th>
                <th>{{ __('admin.settings.history_column_new') }}</th>
                <th>{{ __('admin.settings.history_column_by') }}</th>
                <th>{{ __('admin.settings.history_column_reason') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row->changed_at }}</td>
                    <td><code>{{ $row->old_value }}</code></td>
                    <td><code>{{ $row->new_value }}</code></td>
                    <td>{{ $row->changed_by_admin_id ?? '—' }}</td>
                    <td>{{ $row->reason }}</td>
                </tr>
            @empty
                <tr><td colspan="5">{{ __('admin.settings.history_empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </main>
</body>
</html>
