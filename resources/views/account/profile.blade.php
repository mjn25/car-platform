<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>پروفایل</title>
</head>
<body>
    <main>
        <h1>پروفایل</h1>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p role="alert">{{ session('error') }}</p>
        @endif

        <p>شماره موبایل: {{ $user->phone }} (غیرقابل تغییر)</p>
        <p>نوع حساب: {{ $types[$user->type]['label'] ?? $user->type }} (تغییر نوع: از طریق پشتیبانی)</p>
        @if ($isBusiness && $profile?->business_phone)
            <p>تلفن کسب‌وکار: {{ $profile->business_phone }} (فقط ادمین می‌تواند ثبت کند)</p>
        @endif

        <form method="POST" action="{{ route('account.profile.update') }}">
            @csrf
            @method('PUT')

            @if (! $isBusiness)
                <label for="name">نام و نام خانوادگی</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}">
            @else
                <label for="business_name">نام کسب‌وکار</label>
                <input id="business_name" name="business_name" type="text" value="{{ old('business_name', $profile->business_name ?? '') }}">
                <label for="address">آدرس</label>
                <input id="address" name="address" type="text" value="{{ old('address', $profile->address ?? '') }}">

                {{-- DS-04 §19/§24 — the profile color palette (two-tone circles) --}}
                <fieldset class="mt-4">
                    <legend>رنگ پروفایل</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Modules\Core\Support\ProfileBg::PALETTE as $hex => $name)
                            <label class="flex w-[52px] cursor-pointer flex-col items-center gap-1">
                                <input type="radio" name="profile_bg" value="{{ $hex }}"
                                       @checked(old('profile_bg', $profile?->profile_bg) === $hex) class="sr-only">
                                <span class="size-8 rounded-full transition-all has-[:checked]:border-ink has-[:checked]:ring-2 has-[:checked]:ring-ink/40"
                                      style="background: {{ \App\Modules\Core\Support\ProfileBg::twoTone($hex) }}; border: 1px solid var(--color-line);"></span>
                                <span class="text-[10px] leading-[14px] text-dim">{{ __('identity.profile_bg.'.$name) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-[11px] leading-[24px] text-dim">این رنگ در بج تأیید و پس‌زمینهٔ صفحهٔ شما به کار می‌رود.</p>
                </fieldset>
            @endif

            <label for="city_id">شناسه شهر</label>
            <input id="city_id" name="city_id" type="number" min="1" value="{{ old('city_id', $user->city_id) }}">

            <button type="submit">ذخیره</button>
        </form>

        <form method="POST" action="{{ route('account.sessions.logout_others') }}">
            @csrf
            <button type="submit">خروج از دستگاه‌های دیگر</button>
        </form>
    </main>
</body>
</html>
