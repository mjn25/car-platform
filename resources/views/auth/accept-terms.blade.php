<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>به‌روزرسانی شرایط استفاده</title>
</head>
<body>
    <main>
        <h1>به‌روزرسانی شرایط استفاده</h1>
        <p>نسخه جدیدی از شرایط منتشر شده است؛ برای ادامه باید نسخه جدید را بپذیرید.</p>

        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <form method="POST" action="{{ route('terms.accept') }}">
            @csrf
            @foreach ($pendingDocs as $doc)
                <section>
                    <h2>{{ $doc->title }} — نسخه {{ $doc->version }}</h2>
                    <div style="white-space: pre-wrap; max-height: 20rem; overflow-y: auto;">{{ $doc->body }}</div>
                    <input type="hidden" name="terms_doc_ids[]" value="{{ $doc->id }}">
                    <input type="hidden" name="terms_version_ids[]" value="{{ $doc->version }}">
                    <input type="hidden" name="terms_sha256s[]" value="{{ $doc->body_sha256 }}">
                </section>
            @endforeach

            <label>
                <input type="checkbox" name="accept_terms" value="1">
                شرایط به‌روزشده را خواندم و می‌پذیرم.
            </label>

            <button type="submit">تأیید پذیرش</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">خروج از حساب</button>
        </form>
    </main>
</body>
</html>
