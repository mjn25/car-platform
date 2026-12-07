<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>صندوق پیام‌ها — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:800px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:.8rem}.tag{background:#e7f2ec;color:#0a7d43;border-radius:6px;padding:.15rem .55rem;font-size:.8rem}.unread{background:#c0392b;color:#fff;border-radius:6px;padding:.1rem .5rem;font-size:.85rem}h1{font-size:1.3rem}.empty{background:#fff;border-radius:12px;padding:1.5rem;text-align:center;color:#5c6470}</style>
</head>
<body>
<main>
    <h1>صندوق پیام‌ها</h1>
    @if ($unread > 0)<p><span class="unread">{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($unread) }} پیام خوانده‌نشده</span></p>@endif
    @forelse ($messages as $message)
        <div class="card">
            <p><span class="tag">ارسال‌شده توسط پشتیبانی</span>
                @if ($message->ad_id !== null) — دربارهٔ آگهی شماره {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $message->ad_id) }} @endif</p>
            <p><strong>{{ $message->subject }}</strong></p>
            <p style="line-height:1.9">{{ $message->body }}</p>
            <p style="color:#5c6470;font-size:.85rem">{{ $message->created_at?->setTimezone('Asia/Tehran')->format('Y-m-d H:i') }}</p>
        </div>
    @empty
        <div class="empty">پیامی ندارید.</div>
    @endforelse
    <p><a href="{{ request()->routeIs('showroom.*') ? '/showroom' : '/panel' }}">بازگشت</a></p>
</main>
</body>
</html>
