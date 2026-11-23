<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.users.file_title', ['id' => $user->publicId]) }}</title>
</head>
<body>
    <main>
        <h1>{{ __('admin.users.file_title', ['id' => $user->publicId]) }}</h1>
        <p><a href="{{ route('admin.users') }}">{{ __('admin.users.title') }}</a></p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <section>
            <h2>{{ __('admin.users.profile_title') }}</h2>
            <table border="1">
                <tbody>
                <tr><th>{{ __('admin.users.column_name') }}</th><td>{{ $user->name ?? '—' }}</td></tr>
                <tr><th>{{ __('admin.users.business_name') }}</th><td>{{ $user->businessName ?? '—' }}</td></tr>
                <tr><th>{{ __('admin.users.business_address') }}</th><td>{{ $user->businessAddress ?? '—' }}</td></tr>
                <tr><th>{{ __('admin.users.column_phone') }}</th><td>{{ $maskedPhone }}</td></tr>
                <tr><th>{{ __('admin.users.column_type') }}</th><td>{{ __('identity.registration.types.'.$user->type.'.label') }}</td></tr>
                <tr><th>{{ __('admin.users.column_status') }}</th><td>{{ __('admin.users.status_'.$user->status) }}</td></tr>
                <tr><th>{{ __('admin.users.verification') }}</th><td>{{ $user->verificationStatus }}</td></tr>
                <tr><th>{{ __('admin.users.column_last_login') }}</th><td>{{ $user->lastLoginAt === null ? '—' : \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($user->lastLoginAt)) }}</td></tr>
                </tbody>
            </table>
            <form method="POST" action="{{ route('admin.users.phone-reveal', $user->publicId) }}">
                @csrf
                <button type="submit">{{ __('admin.users.reveal_phone_button') }}</button>
            </form>
            <a href="{{ route('admin.users.timeline', $user->publicId) }}">{{ __('admin.users.timeline_link') }}</a>
        </section>

        <section>
            <h2>{{ __('admin.users.acceptances_title') }}</h2>
            <table border="1">
                <thead>
                <tr>
                    <th>{{ __('admin.users.acceptance_type') }}</th>
                    <th>{{ __('admin.users.acceptance_version') }}</th>
                    <th>{{ __('admin.users.acceptance_hash') }}</th>
                    <th>{{ __('admin.users.acceptance_time') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($acceptances as $a)
                    <tr>
                        <td>{{ $a->type }}</td>
                        <td>{{ $a->version }}</td>
                        <td><code>{{ substr($a->body_sha256, 0, 16) }}…</code></td>
                        <td>{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($a->accepted_at)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ __('admin.users.acceptances_empty') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <section>
            <h2>{{ __('admin.users.sessions_title') }}</h2>
            <ul>
                @forelse ($sessions as $s)
                    <li>{{ substr((string) $s->id, 0, 8) }} — {{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::createFromTimestamp($s->last_activity)) }}</li>
                @empty
                    <li>{{ __('admin.users.sessions_empty') }}</li>
                @endforelse
            </ul>
        </section>

        <section>
            <h2>{{ __('admin.users.notes_title') }}</h2>
            {{-- C §5.5: internal notes — admin-only, append-only --}}
            <ul>
                @forelse ($notes as $note)
                    <li>{{ \App\Modules\Core\Support\TehranClock::toJalali(\Illuminate\Support\Carbon::parse($note->created_at)) }} (#{{ $note->admin_id }}): {{ $note->body }}</li>
                @empty
                    <li>{{ __('admin.users.notes_empty') }}</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('admin.users.notes', $user->publicId) }}">
                @csrf
                <textarea name="body" rows="3" maxlength="1000" required placeholder="{{ __('admin.users.note_placeholder') }}"></textarea>
                <button type="submit">{{ __('admin.users.note_button') }}</button>
            </form>
        </section>
    </main>
</body>
</html>
