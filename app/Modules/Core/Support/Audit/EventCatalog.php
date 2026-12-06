<?php

namespace App\Modules\Core\Support\Audit;

/**
 * A §5.3: event catalog — an event must be listed here before it can be
 * recorded. Modules K, L, I extend the catalog with their own entries.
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
        'user.profile_updated' => ['critical' => false, 'meta' => ['fields', 'review_needed']],
        'user.status_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason']],
        'user.type_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason']],
        'ad.created' => ['critical' => false, 'meta' => []],
        'ad.submitted' => ['critical' => false, 'meta' => ['decision']],
        'ad.status_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason', 'rule']],
        'ad.edited' => ['critical' => false, 'meta' => ['fields', 'reason']],
        'ad.purged' => ['critical' => true, 'meta' => []],
        'ad.bumped' => ['critical' => false, 'meta' => []],
        'ad.renewed' => ['critical' => false, 'meta' => []],
        'ad.image_added' => ['critical' => false, 'meta' => ['image_id']],
        'ad.image_removed' => ['critical' => false, 'meta' => ['image_id']],
        'admin.viewed_user' => ['critical' => true, 'meta' => ['legal_request_id']],
        'admin.viewed_ad_private' => ['critical' => false, 'meta' => []],
        // C §12: admin dashboard events
        'admin.login' => ['critical' => false, 'meta' => ['new_device']],
        'admin.login_failed' => ['critical' => false, 'meta' => ['reason']], // hashed coarse reason, no email
        'admin.2fa_enabled' => ['critical' => false, 'meta' => []],
        'admin.2fa_failed' => ['critical' => false, 'meta' => []],
        'admin.created' => ['critical' => true, 'meta' => ['role']],
        'admin.reauth_passed' => ['critical' => false, 'meta' => []],
        'admin.password_changed' => ['critical' => true, 'meta' => []], // C §12
        'admin.disabled' => ['critical' => true, 'meta' => ['role']], // C §12
        'admin.enabled' => ['critical' => true, 'meta' => ['role']], // C §12
        'admin.role_changed' => ['critical' => true, 'meta' => ['from', 'to', 'reason']], // C §12
        'admin.2fa_reset' => ['critical' => true, 'meta' => ['by_admin_id']], // C §12
        'admin.note_added' => ['critical' => false, 'meta' => ['subject']], // C §12
        'admin.viewed_user_timeline' => ['critical' => false, 'meta' => []], // C §11.4/§12
    ];

    /** Banned meta keys (A §5.5). */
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
