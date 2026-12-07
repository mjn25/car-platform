<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>سفارش‌ها — پنل مدیریت</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:900px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:.8rem}.tag{display:inline-block;border-radius:6px;padding:.15rem .6rem;font-size:.85rem;background:#eceff3;color:#5c6470}.paid{background:#e7f2ec;color:#0a7d43}.failed{background:#fbeaea;color:#a33}h1{font-size:1.3rem}table{width:100%;border-collapse:collapse;font-size:.9rem}td,th{padding:.3rem 0;text-align:right;color:#42464c}input,button{font-family:inherit;border-radius:8px;padding:.35rem .7rem;border:1px solid #d5d9df}button{background:#0a7d43;color:#fff;border:0;cursor:pointer}.flash{background:#e7f2ec;color:#0a7d43;border-radius:8px;padding:.6rem 1rem;margin-bottom:.8rem}.err{background:#fbeaea;color:#a33;border-radius:8px;padding:.6rem 1rem;margin-bottom:.8rem}</style>
</head>
<body>
<main>
    <h1>سفارش‌ها و بازپرداخت</h1>
    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="err">{{ session('error') }}</div>@endif
    @if (count($orders) === 0)
        <div class="card" style="text-align:center;color:#5c6470">سفارشی ثبت نشده است.</div>
    @endif
    @foreach ($orders as $order)
        @php($statusLabels = ['created' => 'ایجادشده', 'pending_payment' => 'در انتظار پرداخت', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'expired' => 'منقضی', 'cancelled' => 'لغوشده', 'refunded' => 'بازپرداخت‌شده'])
        <div class="card">
            <p><strong>سفارش #{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->id) }} — کاربر {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->user_id) }}</strong>
                <span class="tag {{ $order->status === 'paid' ? 'paid' : (in_array($order->status, ['failed', 'refunded']) ? 'failed' : '') }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                @if ($order->invoice_number !== null)<span class="tag">فاکتور {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->invoice_number) }}</span>@endif
                <span class="tag">جمع: {{ \App\Modules\Core\Support\Numbers\FaDigits::plain(number_format((int) $order->total_toman)) }} تومان</span>
            </p>
            @if ($order->status === 'paid')
                <form method="post" action="/admin/orders/{{ $order->id }}/refund" style="display:flex;gap:.5rem;flex-wrap:wrap">
                    @csrf
                    <input type="password" name="current_password" placeholder="گذرواژهٔ فعلی (Re-auth)" autocomplete="current-password">
                    <input type="text" name="reason" placeholder="دلیل بازپرداخت (الزامی)" required>
                    <button type="submit">علامت بازپرداخت</button>
                </form>
            @endif
        </div>
    @endforeach
</main>
</body>
</html>
