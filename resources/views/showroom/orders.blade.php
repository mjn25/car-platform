<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>سفارش‌های نمایشگاه — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:800px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);margin-bottom:.8rem}.tag{display:inline-block;border-radius:6px;padding:.15rem .6rem;font-size:.85rem;background:#eceff3;color:#5c6470}.paid{background:#e7f2ec;color:#0a7d43}.failed{background:#fbeaea;color:#a33}h1{font-size:1.3rem}table{width:100%;border-collapse:collapse;font-size:.9rem}td{padding:.25rem 0;color:#42464c}</style>
</head>
<body>
<main>
    <h1>سفارش‌ها و رسیدها</h1>
    @if (count($orders) === 0)
        <div class="card" style="text-align:center;color:#5c6470">هنوز سفارشی ندارید.</div>
    @endif
    @foreach ($orders as $order)
        @php($statusLabels = ['created' => 'ایجادشده', 'pending_payment' => 'در انتظار پرداخت', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'expired' => 'منقضی', 'cancelled' => 'لغوشده', 'refunded' => 'بازپرداخت‌شده'])
        <div class="card">
            <p><strong>سفارش #{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->id) }}</strong>
                <span class="tag {{ $order->status === 'paid' ? 'paid' : ($order->status === 'failed' ? 'failed' : '') }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                @if ($order->invoice_number !== null)
                    <span class="tag">فاکتور {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->invoice_number) }}</span>
                @endif
            </p>
            <table>
                @foreach ($order->items as $item)
                    <tr><td>مبلغ پایه</td><td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain(number_format((int) $item->unit_price_toman)) }} تومان</td></tr>
                @endforeach
                @if ((int) $order->vat_toman > 0)
                    <tr><td>مالیات بر ارزش افزوده</td><td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain(number_format((int) $order->vat_toman)) }} تومان</td></tr>
                @endif
                <tr><td><strong>جمع کل</strong></td><td><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain(number_format((int) $order->total_toman)) }} تومان</strong></td></tr>
            </table>
        </div>
    @endforeach
</main>
</body>
</html>
