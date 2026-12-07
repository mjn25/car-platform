<?php

return [
    // E §۳: the concrete ModerationGate (module F) when it exists — fully
    // qualified class name. Empty = NullModerationGate in local/testing ONLY;
    // any other environment without a gate refuses to boot (E-T50).
    'moderation_gate' => env('AD_MODERATION_GATE'),

    // F §7.2: the word lists the real gate scans the description against.
    // Data lives here (config), messages live in lang/fa/ads.php.
    'content' => [
        'url_domains' => ['com', 'ir', 'net', 'org', 'io', 'info', 'shop', 'site', 'online', 'me', 'co', 'xyz', 'top'],
        'social_words' => ['تلگرام', 'telegram', 'اینستاگرام', 'instagram', 'واتساپ', 'whatsapp', 'ایتا', 'eitaa', 'روبیکا', 'rubika', 'آیدی'],
        'promo_words' => ['نمایشگاه', 'نمایندگی', 'خریدار عمده', 'فروش عمده', 'پرتخفیف', 'عمده‌فروش', 'دلالی'],
        'profanity' => ['احمق', 'ابله', 'خنگ'],
    ],
];
