<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نتیجهٔ پرداخت — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:600px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.card{background:#fff;border-radius:12px;padding:1.5rem;box-shadow:0 1px 4px rgba(0,0,0,.06);text-align:center}h1{font-size:1.3rem}.ok{color:#0a7d43}.err{color:#a33}</style>
</head>
<body>
<main>
    <div class="card">
        @if ($status === 'paid')
            <h1 class="ok">پرداخت با موفقیت انجام شد</h1>
            @if ($order !== null)
                <p>سفارش #{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $order->id) }} ثبت شد.
                    @if ($invoiceNumber !== null)
                        شمارهٔ فاکتور: {{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $invoiceNumber) }}.
                    @endif
                </p>
            @endif
        @elseif ($status === 'mismatch')
            <h1 class="err">پرداخت ناموفق — مغایرت مبلغ</h1>
            <p>اطلاعات پرداخت با سفارش مطابقت ندارد. اگر وجه کسر شده باشد، با پشتیبانی تماس بگیرید.</p>
        @elseif ($status === 'failed')
            <h1 class="err">پرداخت ناموفق</h1>
            <p>میتوانید دوباره تلاش کنید.</p>
        @else
            <h1 class="err">پرداخت یافت نشد</h1>
        @endif
        <p><a href="/">بازگشت به خانه</a></p>
    </div>
</main>
</body>
</html>
