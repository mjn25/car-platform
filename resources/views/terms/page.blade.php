<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $doc->title }} — نسخه {{ $doc->version }}</title>
</head>
<body>
    <main>
        <h1>{{ $doc->title }}</h1>
        <p>نسخه {{ $doc->version }}</p>

        <div class="terms-body">{!! $body !!}</div>
    </main>
</body>
</html>
