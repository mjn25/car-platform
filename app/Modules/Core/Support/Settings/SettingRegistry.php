<?php

namespace App\Modules\Core\Support\Settings;

/**
 * A §4: typed settings registry in code — the database only stores the
 * override value. Unknown keys cannot be written. Persian labels and
 * descriptions live in lang/fa/settings.php.
 *
 * @see Settings
 */
final class SettingRegistry
{
    public const TYPES = ['int', 'bool', 'string', 'json', 'enum'];

    public const GROUPS = ['otp', 'auth', 'ads', 'retention', 'payments', 'rank', 'limits', 'admin'];

    /**
     * A §4.3 structure of each key:
     * type(int|bool|string|json|enum), default, min, max, enum(list), group,
     * sensitive(bool), requires_second_confirm(bool).
     *
     * @var array<string, array{type: string, default: int|bool|string|list<string>|array<string, mixed>, min: ?int, max: ?int, enum: ?list<string>, group: string, sensitive: bool, requires_second_confirm: bool}>
     */
    private const KEYS = [
        // ---- OTP and login (B) ----
        'otp.expire_seconds' => ['type' => 'int', 'default' => 120, 'min' => 60, 'max' => 600, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.resend_cooldown_seconds' => ['type' => 'int', 'default' => 60, 'min' => 30, 'max' => 300, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.max_attempts_per_code' => ['type' => 'int', 'default' => 5, 'min' => 3, 'max' => 10, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.max_send_per_phone_per_hour' => ['type' => 'int', 'default' => 3, 'min' => 1, 'max' => 10, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.max_send_per_ip_per_minute' => ['type' => 'int', 'default' => 5, 'min' => 1, 'max' => 20, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.max_send_per_ip_per_day' => ['type' => 'int', 'default' => 30, 'min' => 5, 'max' => 200, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.global_max_send_per_hour' => ['type' => 'int', 'default' => 300, 'min' => 10, 'max' => 5000, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.phone_fail_lock_threshold' => ['type' => 'int', 'default' => 10, 'min' => 5, 'max' => 50, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.phone_lock_minutes' => ['type' => 'int', 'default' => 60, 'min' => 5, 'max' => 1440, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.ip_fail_lock_threshold' => ['type' => 'int', 'default' => 20, 'min' => 5, 'max' => 100, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'otp.ip_lock_minutes' => ['type' => 'int', 'default' => 60, 'min' => 5, 'max' => 1440, 'enum' => null, 'group' => 'otp', 'sensitive' => false, 'requires_second_confirm' => false],
        'auth.session_days' => ['type' => 'int', 'default' => 14, 'min' => 1, 'max' => 60, 'enum' => null, 'group' => 'auth', 'sensitive' => false, 'requires_second_confirm' => false],

        // ---- Ads (E) ----
        'ads.active_days' => ['type' => 'int', 'default' => 30, 'min' => 7, 'max' => 90, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.draft_ttl_days' => ['type' => 'int', 'default' => 30, 'min' => 7, 'max' => 180, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.min_images' => ['type' => 'int', 'default' => 3, 'min' => 0, 'max' => 5, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.max_images' => ['type' => 'int', 'default' => 10, 'min' => 1, 'max' => 20, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.image.max_mb' => ['type' => 'int', 'default' => 4, 'min' => 1, 'max' => 10, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.image.max_pixels' => ['type' => 'int', 'default' => 16000000, 'min' => 1000000, 'max' => 50000000, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.image.min_width' => ['type' => 'int', 'default' => 640, 'min' => 200, 'max' => 2000, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.image.min_height' => ['type' => 'int', 'default' => 480, 'min' => 200, 'max' => 2000, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.image.max_output_width' => ['type' => 'int', 'default' => 1600, 'min' => 800, 'max' => 3000, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.image.webp_quality' => ['type' => 'int', 'default' => 80, 'min' => 50, 'max' => 95, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.description.min_persian_percent' => ['type' => 'int', 'default' => 50, 'min' => 0, 'max' => 100, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.max_active_per_user' => ['type' => 'int', 'default' => 5, 'min' => 1, 'max' => 50, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.max_active_same_model' => ['type' => 'int', 'default' => 2, 'min' => 1, 'max' => 20, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.submits_per_day' => ['type' => 'int', 'default' => 10, 'min' => 1, 'max' => 100, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.review.price_outlier_percent' => ['type' => 'int', 'default' => 80, 'min' => 10, 'max' => 99, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.review.outlier_min_sample' => ['type' => 'int', 'default' => 3, 'min' => 2, 'max' => 20, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.description.min_chars' => ['type' => 'int', 'default' => 20, 'min' => 0, 'max' => 200, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.description.max_chars' => ['type' => 'int', 'default' => 2000, 'min' => 200, 'max' => 5000, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.price.min' => ['type' => 'int', 'default' => 10000000, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.price.max' => ['type' => 'int', 'default' => 100000000000, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.mileage.max' => ['type' => 'int', 'default' => 2000000, 'min' => 100000, 'max' => 5000000, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.moderation_mode' => ['type' => 'enum', 'default' => 'auto_then_manual', 'min' => null, 'max' => null, 'enum' => ['auto_then_manual', 'manual_only'], 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.auto_review_max_minutes' => ['type' => 'int', 'default' => 15, 'min' => 5, 'max' => 120, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.bump.per_ad_per_day' => ['type' => 'int', 'default' => 1, 'min' => 0, 'max' => 10, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.bump.per_user_per_day' => ['type' => 'int', 'default' => 5, 'min' => 0, 'max' => 100, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.renew.window_days' => ['type' => 'int', 'default' => 30, 'min' => 0, 'max' => 365, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],
        'ads.renew.max_times' => ['type' => 'int', 'default' => 0, 'min' => 0, 'max' => 100, 'enum' => null, 'group' => 'ads', 'sensitive' => false, 'requires_second_confirm' => false],

        // ---- Retention (L) ----
        'showroom.bulk_max' => ['type' => 'int', 'default' => 50, 'min' => 5, 'max' => 200, 'enum' => null, 'group' => 'showroom', 'sensitive' => false, 'requires_second_confirm' => false],
        'showroom.list_page_size' => ['type' => 'int', 'default' => 25, 'min' => 10, 'max' => 100, 'enum' => null, 'group' => 'showroom', 'sensitive' => false, 'requires_second_confirm' => false],
        'showroom.expiry_warning_days' => ['type' => 'int', 'default' => 7, 'min' => 1, 'max' => 30, 'enum' => null, 'group' => 'showroom', 'sensitive' => false, 'requires_second_confirm' => false],
        'showroom.trial_max_active' => ['type' => 'int', 'default' => 20, 'min' => 1, 'max' => 200, 'enum' => null, 'group' => 'showroom', 'sensitive' => false, 'requires_second_confirm' => false],
        'panel.list_page_size' => ['type' => 'int', 'default' => 10, 'min' => 5, 'max' => 50, 'enum' => null, 'group' => 'panel', 'sensitive' => false, 'requires_second_confirm' => false],
        'retention.user_view_months' => ['type' => 'int', 'default' => 6, 'min' => 1, 'max' => 24, 'enum' => null, 'group' => 'retention', 'sensitive' => false, 'requires_second_confirm' => false],
        'retention.server_months' => ['type' => 'int', 'default' => 12, 'min' => 6, 'max' => 36, 'enum' => null, 'group' => 'retention', 'sensitive' => false, 'requires_second_confirm' => false],
        'retention.ads_server_months' => ['type' => 'int', 'default' => 24, 'min' => 12, 'max' => 60, 'enum' => null, 'group' => 'retention', 'sensitive' => false, 'requires_second_confirm' => false],
        'retention.personal_image_days' => ['type' => 'int', 'default' => 30, 'min' => 7, 'max' => 365, 'enum' => null, 'group' => 'retention', 'sensitive' => false, 'requires_second_confirm' => false],
        'retention.audit_months' => ['type' => 'int', 'default' => 24, 'min' => 12, 'max' => 60, 'enum' => null, 'group' => 'retention', 'sensitive' => false, 'requires_second_confirm' => false],
        'retention.otp_hours' => ['type' => 'int', 'default' => 24, 'min' => 1, 'max' => 168, 'enum' => null, 'group' => 'retention', 'sensitive' => false, 'requires_second_confirm' => false],

        // ---- Payments and rank (M/H; definition only for now) ----
        'payments.enabled' => ['type' => 'bool', 'default' => false, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'payments', 'sensitive' => true, 'requires_second_confirm' => true],
        // M §12 — billing/pin/feature flags (payments stay OFF until e-Namad)
        'billing.show_plans_when_disabled' => ['type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'billing.vat_percent' => ['type' => 'int', 'default' => 0, 'min' => 0, 'max' => 30, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'billing.grace_days' => ['type' => 'int', 'default' => 3, 'min' => 0, 'max' => 30, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'billing.pack_hold_days' => ['type' => 'int', 'default' => 30, 'min' => 7, 'max' => 90, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'billing.bump_credit_max' => ['type' => 'int', 'default' => 5000, 'min' => 100, 'max' => 20000, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'billing.order_expire_minutes' => ['type' => 'int', 'default' => 15, 'min' => 5, 'max' => 120, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'pin.max_per_list' => ['type' => 'int', 'default' => 3, 'min' => 1, 'max' => 20, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'features.sms_notify_enabled' => ['type' => 'bool', 'default' => false, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],
        'features.auto_bump_hour' => ['type' => 'int', 'default' => 8, 'min' => 0, 'max' => 23, 'enum' => null, 'group' => 'payments', 'sensitive' => false, 'requires_second_confirm' => false],

        // ---- Ad stats (N §8) ----
        'stats.enabled' => ['type' => 'bool', 'default' => true, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.dedupe_minutes' => ['type' => 'int', 'default' => 30, 'min' => 5, 'max' => 1440, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.dedupe_retention_hours' => ['type' => 'int', 'default' => 48, 'min' => 24, 'max' => 168, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.phone_reveal.max_per_visitor_per_hour' => ['type' => 'int', 'default' => 20, 'min' => 1, 'max' => 200, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.phone_reveal.max_per_ip_per_day' => ['type' => 'int', 'default' => 100, 'min' => 10, 'max' => 2000, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.phone_reveal.max_distinct_ads_per_hour' => ['type' => 'int', 'default' => 15, 'min' => 3, 'max' => 100, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.beacon.max_per_hour' => ['type' => 'int', 'default' => 120, 'min' => 30, 'max' => 1000, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'stats.bot_user_agents' => ['type' => 'json', 'default' => ['bot', 'crawl', 'spider', 'curl', 'wget', 'python', 'headless', 'httpclient', 'java/', 'go-http'], 'min' => null, 'max' => null, 'enum' => null, 'group' => 'stats', 'sensitive' => false, 'requires_second_confirm' => false],
        'rank.weight.package' => ['type' => 'int', 'default' => 0, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'rank', 'sensitive' => false, 'requires_second_confirm' => false],
        'rank.weight.verified' => ['type' => 'int', 'default' => 100, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'rank', 'sensitive' => false, 'requires_second_confirm' => false],
        'rank.weight.freshness_halflife_hours' => ['type' => 'int', 'default' => 72, 'min' => null, 'max' => null, 'enum' => null, 'group' => 'rank', 'sensitive' => false, 'requires_second_confirm' => false],

        // ---- User-type limits (F; initial values — will definitely be revised) ----
        'limits.daily.personal' => ['type' => 'int', 'default' => 2, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.daily.showroom' => ['type' => 'int', 'default' => 20, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.daily.dealership' => ['type' => 'int', 'default' => 20, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.daily.broker' => ['type' => 'int', 'default' => 5, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.active.personal' => ['type' => 'int', 'default' => 3, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.active.showroom' => ['type' => 'int', 'default' => 200, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.active.dealership' => ['type' => 'int', 'default' => 200, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.active.broker' => ['type' => 'int', 'default' => 20, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.min_interval_seconds.personal' => ['type' => 'int', 'default' => 0, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.min_interval_seconds.showroom' => ['type' => 'int', 'default' => 0, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.min_interval_seconds.dealership' => ['type' => 'int', 'default' => 0, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],
        'limits.min_interval_seconds.broker' => ['type' => 'int', 'default' => 0, 'min' => 0, 'max' => null, 'enum' => null, 'group' => 'limits', 'sensitive' => false, 'requires_second_confirm' => false],

        // ---- Admin dashboard (C §13) ----
        'admin.session_idle_minutes' => ['type' => 'int', 'default' => 30, 'min' => 5, 'max' => 120, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.session_max_hours' => ['type' => 'int', 'default' => 8, 'min' => 1, 'max' => 24, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.reauth_minutes' => ['type' => 'int', 'default' => 10, 'min' => 1, 'max' => 60, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.login_max_failures' => ['type' => 'int', 'default' => 5, 'min' => 3, 'max' => 20, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.login_lock_minutes' => ['type' => 'int', 'default' => 15, 'min' => 5, 'max' => 1440, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.password_min_length' => ['type' => 'int', 'default' => 12, 'min' => 10, 'max' => 64, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.ip_allowlist' => ['type' => 'json', 'default' => [], 'min' => null, 'max' => null, 'enum' => null, 'group' => 'admin', 'sensitive' => true, 'requires_second_confirm' => true],
        'admin.bulk_max' => ['type' => 'int', 'default' => 50, 'min' => 1, 'max' => 200, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.export_max_rows' => ['type' => 'int', 'default' => 5000, 'min' => 100, 'max' => 50000, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'admin.export_link_minutes' => ['type' => 'int', 'default' => 15, 'min' => 5, 'max' => 60, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
        'tags.max_per_user' => ['type' => 'int', 'default' => 10, 'min' => 1, 'max' => 30, 'enum' => null, 'group' => 'admin', 'sensitive' => false, 'requires_second_confirm' => false],
    ];

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::KEYS);
    }

    /**
     * @return array{type: string, default: mixed, min: ?int, max: ?int, enum: ?list<string>, group: string, sensitive: bool, requires_second_confirm: bool}
     */
    public static function definition(string $key): array
    {
        if (! self::has($key)) {
            throw new \RuntimeException(__('settings.errors.unknown_key', ['key' => $key]));
        }

        return self::KEYS[$key];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::KEYS);
    }
}
