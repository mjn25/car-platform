<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>پنل کاربری — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:900px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1rem 1.25rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:1rem}nav a{display:inline-block;margin-inline-end:.75rem;color:#0a5c9d;text-decoration:none}nav a span{background:#e7f2ec;border-radius:6px;padding:.05rem .4rem;font-size:.8rem}h1{font-size:1.3rem}</style>
</head>
<body>
<main>
    <h1>پنل کاربری</h1>
    <div class="card">
        <p>شما {{ \App\Modules\Core\Support\Numbers\FaDigits::format($counts['active']) }} آگهی فعال دارید.</p>
        <nav>
            <a href="{{ route('panel.ads.index', ['tab' => 'active']) }}">فعال <span>{{ $counts['active'] }}</span></a>
            <a href="{{ route('panel.ads.index', ['tab' => 'pending']) }}">در انتظار <span>{{ $counts['pending_review'] }}</span></a>
            <a href="{{ route('panel.ads.index', ['tab' => 'rejected']) }}">ردشده <span>{{ $counts['rejected'] }}</span></a>
            <a href="{{ route('panel.ads.index', ['tab' => 'draft']) }}">پیش‌نویس <span>{{ $counts['draft'] }}</span></a>
            <a href="{{ route('panel.ads.index', ['tab' => 'archive']) }}">آرشیو <span>{{ $counts['expired'] + $counts['sold'] + $counts['deleted'] + $counts['suspended'] }}</span></a>
        </nav>
    </div>
    <div class="card">
        <p><a href="{{ route('panel.messages') }}">صندوق پیام‌ها</a>
            @if ($unreadMessages > 0)<span style="background:#c0392b;color:#fff;border-radius:6px;padding:.1rem .5rem;font-size:.85rem">{{ \App\Modules\Core\Support\Numbers\FaDigits::format($unreadMessages) }}</span>@endif</p>
        <p><a href="{{ route('panel.orders') }}">سفارش‌ها</a> — <a href="{{ route('account.profile.form') }}">پروفایل</a></p>
    </div>
</main>
</body>
</html>
