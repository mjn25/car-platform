<?php

/**
 * A §4: English fallback labels/descriptions of the settings registry keys
 * (primary user-facing text is Persian in lang/fa/settings.php).
 */
return [
    'keys' => [
        // ---- OTP and login (B) ----
        'otp.expire_seconds' => [
            'label' => 'OTP code lifetime',
            'description' => 'How long an OTP code stays valid after being sent.',
        ],
        'otp.resend_cooldown_seconds' => [
            'label' => 'Resend cooldown',
            'description' => 'Minimum interval between two consecutive codes for one phone number.',
        ],
        'otp.max_attempts_per_code' => [
            'label' => 'Max attempts per code',
            'description' => 'After this many wrong answers the code is invalidated.',
        ],
        'otp.max_send_per_phone_per_hour' => [
            'label' => 'Per-phone hourly send cap',
            'description' => 'Maximum codes sent to one phone number per hour.',
        ],
        'otp.max_send_per_ip_per_minute' => [
            'label' => 'Per-IP per-minute send cap',
            'description' => 'Defense against bulk sending from one IP address.',
        ],
        'otp.max_send_per_ip_per_day' => [
            'label' => 'Per-IP daily send cap',
            'description' => 'Maximum codes for one IP per Tehran calendar day.',
        ],
        'otp.global_max_send_per_hour' => [
            'label' => 'Global hourly SMS cap',
            'description' => 'Global cap against cost-abuse attacks.',
        ],
        'otp.phone_fail_lock_threshold' => [
            'label' => 'Phone lock threshold',
            'description' => 'Failed verifications per hour that lock the phone number.',
        ],
        'otp.phone_lock_minutes' => [
            'label' => 'Phone lock duration (minutes)',
            'description' => 'How long a phone number stays locked after the failure threshold.',
        ],
        'otp.ip_fail_lock_threshold' => [
            'label' => 'IP lock threshold',
            'description' => 'Failed verifications per hour that lock the IP.',
        ],
        'otp.ip_lock_minutes' => [
            'label' => 'IP lock duration (minutes)',
            'description' => 'How long an IP stays locked after the failure threshold.',
        ],
        'auth.session_days' => [
            'label' => 'Session lifetime (days)',
            'description' => 'Session expires after this many idle days.',
        ],

        // ---- Ads (E) ----
        'ads.active_days' => [
            'label' => 'Ad active period (days)',
            'description' => 'The ad expires after this many days.',
        ],
        'ads.draft_ttl_days' => [
            'label' => 'Draft retention (days)',
            'description' => 'Drafts older than this are cleaned up.',
        ],
        'ads.min_images' => [
            'label' => 'Minimum images',
            'description' => 'Minimum images required to submit an ad.',
        ],
        'ads.max_images' => [
            'label' => 'Maximum images',
            'description' => 'Maximum images allowed per ad.',
        ],
        'ads.image.max_mb' => [
            'label' => 'Max image size (MB)',
            'description' => 'Upload size cap per image file.',
        ],
        'ads.image.max_pixels' => [
            'label' => 'Max total image pixels',
            'description' => 'Dimension cap against pixel bombs.',
        ],
        'ads.image.min_width' => [
            'label' => 'Minimum image width',
            'description' => 'Smallest accepted image width.',
        ],
        'ads.image.min_height' => [
            'label' => 'Minimum image height',
            'description' => 'Smallest accepted image height.',
        ],
        'ads.image.max_output_width' => [
            'label' => 'Max output width',
            'description' => 'Larger images are downscaled to this width.',
        ],
        'ads.image.webp_quality' => [
            'label' => 'WebP output quality',
            'description' => 'Re-encoding quality for images.',
        ],
        'ads.description.min_chars' => [
            'label' => 'Minimum description characters',
            'description' => 'Minimum length of the ad description text.',
        ],
        'ads.description.max_chars' => [
            'label' => 'Maximum description characters',
            'description' => 'Maximum length of the ad description text.',
        ],
        'ads.price.min' => [
            'label' => 'Minimum price (toman)',
            'description' => 'Minimum ad price; 0 means no minimum.',
        ],
        'ads.price.max' => [
            'label' => 'Maximum price (toman)',
            'description' => 'Maximum ad price.',
        ],
        'ads.mileage.max' => [
            'label' => 'Maximum mileage (km)',
            'description' => 'Maximum mileage accepted in the form.',
        ],
        'ads.moderation_mode' => [
            'label' => 'Ad moderation mode',
            'description' => 'Automatic-then-manual, or manual only.',
        ],
        'ads.auto_review_max_minutes' => [
            'label' => 'Max auto-review queue wait (minutes)',
            'description' => 'After this wait the ad moves to the manual queue.',
        ],
        'ads.bump.per_ad_per_day' => [
            'label' => 'Bump cap per ad per day',
            'description' => 'Maximum bumps for one ad per Tehran day.',
        ],
        'ads.bump.per_user_per_day' => [
            'label' => 'Bump cap per user per day',
            'description' => 'Maximum bumps for one user per Tehran day.',
        ],
        'ads.renew.window_days' => [
            'label' => 'Renewal window before expiry (days)',
            'description' => 'Distance to expiry within which renewal is allowed; 0 means anytime.',
        ],
        'ads.renew.max_times' => [
            'label' => 'Maximum renewals',
            'description' => '0 means unlimited.',
        ],

        // ---- Retention (L) ----
        'retention.user_view_months' => [
            'label' => 'Inactive-ad visibility in user panel (months)',
            'description' => 'How long an inactive ad stays visible in the user panel.',
        ],
        'retention.server_months' => [
            'label' => 'Other user data retention (months)',
            'description' => 'Messages and account data; final user deletion only after their ads are purged.',
        ],
        'retention.ads_server_months' => [
            'label' => 'Ad retention (months)',
            'description' => 'How long ad records, images and stats are kept before final deletion.',
        ],
        'retention.personal_image_days' => [
            'label' => 'Personal-user image cleanup (days)',
            'description' => 'Physical deletion of images of inactive ads of personal users.',
        ],
        'retention.audit_months' => [
            'label' => 'Audit log retention (months)',
            'description' => 'Unless subject to a legal hold.',
        ],
        'retention.otp_hours' => [
            'label' => 'OTP row retention (hours)',
            'description' => 'Deletes old rows of the OTP table.',
        ],

        // ---- Payments and rank (M/H) ----
        'payments.enabled' => [
            'label' => 'Payments enabled',
            'description' => 'Stays off until e-Namad registration; changing it needs owner second confirmation.',
        ],
        'rank.weight.package' => [
            'label' => 'Package weight in ranking',
            'description' => 'Stays zero until paid packages launch.',
        ],
        'rank.weight.verified' => [
            'label' => 'Verified weight in ranking',
            'description' => 'Per document H.',
        ],
        'rank.weight.freshness_halflife_hours' => [
            'label' => 'Freshness half-life (hours)',
            'description' => 'Per document H.',
        ],

        // ---- User-type limits (F; initial values) ----
        'limits.daily.personal' => [
            'label' => 'Daily submit cap, personal',
            'description' => 'Maximum ads submitted per Tehran calendar day.',
        ],
        'limits.daily.showroom' => [
            'label' => 'Daily submit cap, showroom',
            'description' => 'Maximum ads submitted per Tehran calendar day.',
        ],
        'limits.daily.dealership' => [
            'label' => 'Daily submit cap, dealership',
            'description' => 'Maximum ads submitted per Tehran calendar day.',
        ],
        'limits.daily.broker' => [
            'label' => 'Daily submit cap, broker',
            'description' => 'Maximum ads submitted per Tehran calendar day.',
        ],
        'limits.active.personal' => [
            'label' => 'Active-ad cap, personal',
            'description' => 'Maximum simultaneously active ads.',
        ],
        'limits.active.showroom' => [
            'label' => 'Active-ad cap, showroom',
            'description' => 'Maximum simultaneously active ads.',
        ],
        'limits.active.dealership' => [
            'label' => 'Active-ad cap, dealership',
            'description' => 'Maximum simultaneously active ads.',
        ],
        'limits.active.broker' => [
            'label' => 'Active-ad cap, broker',
            'description' => 'Maximum simultaneously active ads.',
        ],
        'limits.min_interval_seconds.personal' => [
            'label' => 'Minimum submit interval, personal (seconds)',
            'description' => '0 means no enforced interval; finalized in document F.',
        ],
        'limits.min_interval_seconds.showroom' => [
            'label' => 'Minimum submit interval, showroom (seconds)',
            'description' => '0 means no enforced interval; finalized in document F.',
        ],
        'limits.min_interval_seconds.dealership' => [
            'label' => 'Minimum submit interval, dealership (seconds)',
            'description' => '0 means no enforced interval; finalized in document F.',
        ],
        'limits.min_interval_seconds.broker' => [
            'label' => 'Minimum submit interval, broker (seconds)',
            'description' => '0 means no enforced interval; finalized in document F.',
        ],
    ],

    'errors' => [
        'unknown_key' => 'Setting key ":key" is not registered.',
        'below_min' => 'Value of ":key" is below the allowed minimum (:min).',
        'above_max' => 'Value of ":key" is above the allowed maximum (:max).',
        'invalid_type' => 'Value of ":key" does not match the declared type (:type).',
        'invalid_enum' => 'Value of ":key" must be one of the allowed values: :values.',
        'reason_required' => 'A change reason is required (at least 10 characters).',
        'second_confirm_required' => 'Changing ":key" requires a second confirmation.',
        'owner_required' => 'Only the owner may change ":key".',
    ],
];
