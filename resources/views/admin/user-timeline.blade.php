<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.users.timeline_title', ['id' => $user->publicId]) }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.users.timeline_title', ['id' => $user->publicId]) }}</h1>
        <p><a href="{{ route('admin.users.file', $user->publicId) }}">{{ __('admin.users.file_title', ['id' => $user->publicId]) }}</a></p>
        {{-- C §11.4: operational timeline — events only, NO IP/UA --}}
        <p>{{ __('admin.users.timeline_notice') }}</p>

        <table border="1">
            <thead>
            <tr>
                <th>{{ __('admin.audit.column_time') }} (شمسی)</th>
                <th>UTC</th>
                <th>{{ __('admin.audit.column_event') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td>{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($event->occurred_at)) }}</td>
                    <td>{{ $event->occurred_at }}</td>
                    <td>{{ $event->event_type }}</td>
                </tr>
            @empty
                <tr><td colspan="3">{{ __('admin.audit.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </main>
</body>
</html>
