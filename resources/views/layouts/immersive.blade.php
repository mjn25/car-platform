<!DOCTYPE html>
{{-- Design system §۲/§۳۰ — the immersive shell (ad wizard, reorder, admin
    forms): same base as layouts/app.blade.php, no bottom navbar space and
    no page-in animation (the wizard draws its own header/progress). --}}
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#f4f4f6">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0b0b10">
    <title>@yield('title', config('app.name'))</title>
    @yield('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            try {
                if (localStorage.getItem('theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) { /* private mode */ }
        })();
    </script>
</head>
<body class="immersive">
    <div class="mx-auto min-h-dvh max-w-[520px] bg-cream text-ink sm:max-w-[640px] md:max-w-3xl lg:max-w-5xl">
        @yield('content')
    </div>
    <x-toast/>
</body>
</html>
