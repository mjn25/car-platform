<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ request()->cookie('theme') === 'dark' ? '#121212' : '#F2EFE9' }}">
    <title>@yield('title', config('app.name'))</title>
    @vite('resources/css/app.css')
    @vite('resources/js/app.js')
    <script>
        (function () {
            try {
                if (localStorage.getItem('theme') === 'dark'
                    || (localStorage.getItem('theme') === null
                        && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) { /* private mode */ }
        })();
    </script>
</head>
<body class="admin">
    {{-- §24 — the admin shell: the same 520 container and tokens, no
        user navbar; the caller renders its own page header --}}
    <div class="mx-auto min-h-dvh max-w-[520px] bg-cream text-ink sm:max-w-[640px] md:max-w-3xl lg:max-w-5xl">
        @yield('adminbar')
        @yield('content')
    </div>
    <x-toast/>
</body>
</html>
