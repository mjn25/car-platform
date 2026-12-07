<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>آمار نمایشگاه — دیوار خودرو</title>
    <style>body{font-family:Tahoma,sans-serif;margin:0;background:#f6f7f9;color:#1b1c1e}main{max-width:860px;margin:0 auto;padding:clamp(1rem,3vw,2rem)}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.8rem;margin-bottom:1rem}.card{background:#fff;border-radius:12px;padding:1rem 1.2rem;box-shadow:0 1px 4px rgba(0,0,0,.06);text-align:center}.card strong{display:block;font-size:1.6rem;color:#0a5c9d}h1{font-size:1.3rem}table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06);font-size:.9rem}th,td{padding:.5rem .8rem;text-align:right;border-bottom:1px solid #eef0f3}th{color:#5c6470;font-weight:600}.note{color:#5c6470;font-size:.85rem}a.btn{display:inline-block;background:#0a5c9d;color:#fff;border-radius:8px;padding:.45rem 1rem;text-decoration:none}</style>
</head>
<body>
<main>
    <h1>{{ __('stats.showroom_title') }}</h1>
    <div class="cards">
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $days7['impressions']) }}</strong>{{ __('stats.card_impressions') }} (۷ روز)</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $days7['views']) }}</strong>{{ __('stats.card_views') }} (۷ روز)</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $days7['phone_reveals']) }}</strong>{{ __('stats.card_phone') }} (۷ روز)</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $days30['impressions']) }}</strong>{{ __('stats.card_impressions') }} (۳۰ روز)</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $days30['views']) }}</strong>{{ __('stats.card_views') }} (۳۰ روز)</div>
        <div class="card"><strong>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $days30['phone_reveals']) }}</strong>{{ __('stats.card_phone') }} (۳۰ روز)</div>
    </div>
    <p><a class="btn" href="{{ route('showroom.stats.export') }}">{{ __('stats.csv_export') }}</a></p>
    @if (count($top) > 0)
        <table>
            <tr><th>آگهی</th><th>{{ __('stats.day') }}</th><th>{{ __('stats.card_impressions') }}</th><th>{{ __('stats.card_views') }}</th><th>{{ __('stats.card_phone') }}</th></tr>
            @foreach ($top as $row)
                <tr>
                    <td>{{ $row[1] }}</td>
                    <td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain($row[2]) }}</td>
                    <td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $row[3]) }}</td>
                    <td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $row[4]) }}</td>
                    <td>{{ \App\Modules\Core\Support\Numbers\FaDigits::plain((int) $row[5]) }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <p class="note">{{ __('stats.empty_data') }}</p>
    @endif
    <p class="note">{{ __('stats.showroom_note') }}</p>
</main>
</body>
</html>
