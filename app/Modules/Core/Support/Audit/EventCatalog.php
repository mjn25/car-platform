<?php

namespace App\Modules\Core\Support\Audit;

/**
 * A §۵.۳: کاتالوگ رویدادها — رویداد بدون ورود در کاتالوگ مجاز نیست.
 * بخش‌های K، L، I کاتالوگ خود را اینجا اضافه می‌کنند.
 */
final class EventCatalog
{
    /**
     * @var array<string, array{critical: bool, meta: list<string>}>
     */
    public const EVENTS = [
        'settings.changed' => ['critical' => true, 'meta' => ['key', 'old', 'new', 'reason']],
        'terms.published' => ['critical' => true, 'meta' => ['type', 'version', 'requires_reacceptance']],
        'terms.accepted' => ['critical' => true, 'meta' => ['type', 'version', 'body_sha256']],
        'otp.sent' => ['critical' => false, 'meta' => ['phone_hash', 'channel']],
        'otp.verify_failed' => ['critical' => false, 'meta' => ['phone_hash', 'attempts_left']],
        'otp.locked' => ['critical' => false, 'meta' => ['phone_hash', 'ip', 'reason', 'until']],
        'otp.global_limit_hit' => ['critical' => false, 'meta' => ['count']],
        'user.registered' => ['critical' => true, 'meta' => ['type']],
        'user.login' => ['critical' => false, 'meta' => []],
        'user.logout' => ['critical' => false, 'meta' => []],
        'user.profile_updated' => ['critical' => false, 'meta' => ['fields']],
        'user.status_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason']],
        'user.type_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason']],
        'ad.created' => ['critical' => false, 'meta' => []],
        'ad.submitted' => ['critical' => false, 'meta' => ['decision']],
        'ad.status_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason', 'rule']],
        'ad.edited' => ['critical' => false, 'meta' => ['fields']],
        'ad.bumped' => ['critical' => false, 'meta' => []],
        'ad.renewed' => ['critical' => false, 'meta' => []],
        'ad.image_added' => ['critical' => false, 'meta' => ['image_id']],
        'ad.image_removed' => ['critical' => false, 'meta' => ['image_id']],
        'ad.purged' => ['critical' => true, 'meta' => []],
        'admin.viewed_user' => ['critical' => true, 'meta' => ['legal_request_id']],
        'admin.viewed_ad_private' => ['critical' => false, 'meta' => []],
    ];

    /** کلیدهای ممنوع در meta (A §۵.۵). */
    public const BANNED_META_KEYS = ['password', 'otp', 'code', 'token', 'secret', 'authorization', 'card', 'national_id'];

    public static function exists(string $event): bool
    {
        return array_key_exists($event, self::EVENTS);
    }

    public static function isCritical(string $event): bool
    {
        return self::EVENTS[$event]['critical'];
    }

    /** @return list<string> */
    public static function allowedMetaKeys(string $event): array
    {
        return self::EVENTS[$event]['meta'];
    }
}
