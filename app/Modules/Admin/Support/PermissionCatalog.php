<?php

namespace App\Modules\Admin\Support;

/**
 * C §7.1: the permission catalog is FIXED IN CODE — permissions are never
 * created from the UI; a new permission ships with a deployment.
 *
 * ★ = owner-only (irrevocable): these can never be granted to a non-owner
 * role, by UI or API (C §7.3.2, C-T34).
 */
final class PermissionCatalog
{
    /** @var list<string> */
    public const ALL = [
        // ads
        'ads.view', 'ads.view_private', 'ads.review', 'ads.suspend', 'ads.edit',
        'ads.edit_locked', 'ads.create_for_user', 'ads.bypass_limits', 'ads.export',
        // users
        'users.view', 'users.view_phone', 'users.view_timeline', 'users.create',
        'users.edit', 'users.suspend', 'users.logout_sessions', 'users.ban',
        'users.change_type', 'users.delete', 'users.restore', 'users.export',
        'users.export_phone', 'users.tag',
        // tags
        'tags.manage',
        // messages and notes
        'messages.send', 'notes.write',
        // blog
        'blog.view', 'blog.write', 'blog.publish', 'blog.delete', 'blog.view_stats',
        'comments.moderate', 'comments.edit', 'comments.delete',
        // reports (K)
        'reports.view', 'reports.handle',
        // verification (I)
        'verification.record', 'verification.revoke',
        // catalog (D)
        'catalog.manage',
        // packages and payments (M)
        'orders.view', 'orders.refund', 'entitlements.grant',
        // settings
        'settings.view', 'settings.edit', 'terms.manage',
        // audit
        'audit.view', 'audit.export', 'audit.reveal_ip',
        // legal (L)
        'legal.view', 'legal.manage', 'legal.approve', 'legal.export',
        // stats
        'stats.view',
        // admins and roles
        'admins.view', 'admins.manage', 'roles.manage',
    ];

    /** @var list<string> owner-only, never grantable to other roles */
    public const OWNER_ONLY = [
        'ads.edit_locked', 'ads.bypass_limits', 'users.ban', 'users.change_type',
        'users.delete', 'users.restore', 'users.export_phone', 'audit.export',
        'audit.reveal_ip', 'legal.view', 'legal.manage', 'legal.approve',
        'legal.export', 'settings.edit', 'terms.manage', 'admins.manage', 'roles.manage',
    ];

    /**
     * C §7.3.9: a custom role cannot hold a permission without its dependency.
     */
    public const DEPENDENCIES = [
        'users.view_phone' => 'users.view',
        'users.view_timeline' => 'users.view',
        'users.export_phone' => 'users.export',
        'audit.reveal_ip' => 'audit.view',
    ];

    /**
     * C §7.2: system roles (seed, irremovable) [assumption]. Persian labels
     * live in lang/fa/admin.php (roles.*).
     *
     * @var array<string, string>
     */
    public const SYSTEM_ROLES = [
        'owner' => 'Owner',
        'ad_manager' => 'Ad manager',
        'support' => 'Support',
        'blogger' => 'Blogger',
        'observer' => 'Observer',
    ];

    /**
     * @var array<string, list<string>>
     */
    public const SYSTEM_ROLE_PERMISSIONS = [
        'ad_manager' => [
            'ads.view', 'ads.view_private', 'ads.review', 'ads.edit', 'ads.suspend',
            'ads.create_for_user', 'users.tag', 'messages.send', 'notes.write',
            'reports.view', 'reports.handle', 'verification.record', 'catalog.manage',
            'settings.view', 'stats.view', 'orders.view', 'entitlements.grant',
        ],
        'support' => [
            'ads.view', 'ads.view_private', 'ads.create_for_user',
            'users.view', 'users.view_timeline', 'users.view_phone', 'users.create',
            'users.edit', 'users.suspend', 'users.logout_sessions', 'users.tag',
            'messages.send', 'notes.write', 'reports.view', 'reports.handle',
            'verification.record', 'stats.view',
        ],
        'blogger' => [
            'blog.view', 'blog.write', 'blog.view_stats', 'comments.moderate', 'stats.view',
        ],
        'observer' => [
            'ads.view', 'ads.view_private', 'users.view', 'users.view_timeline',
            'blog.view', 'reports.view', 'stats.view',
        ],
    ];

    public static function exists(string $permission): bool
    {
        return in_array($permission, self::ALL, true);
    }

    public static function isOwnerOnly(string $permission): bool
    {
        return in_array($permission, self::OWNER_ONLY, true);
    }

    /** @return list<string> */
    public static function grantedPermissions(string $roleName): array
    {
        if ($roleName === 'owner') {
            return self::ALL;
        }

        return self::SYSTEM_ROLE_PERMISSIONS[$roleName] ?? [];
    }
}
