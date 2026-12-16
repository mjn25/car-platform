<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\PermissionCatalog;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\AdminPrivilege;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §7 / C-T11/T13/T31 + C §4.6: نقش‌های سیستمی و کاتالوگ مجوز — ماتریس
 * §7.2 برای همه نقش‌ها، مجوزهای ★ فقط مالک، اسکن مسیرها، اتصال OwnerPrivilege.
 */
final class AdminRolesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function c_t11_the_full_matrix_of_c_7_2_holds_for_every_system_role(): void
    {
        // every cell of the doc's table, positive AND negative
        foreach (PermissionCatalog::SYSTEM_ROLES as $roleName => $description) {
            $admin = $this->makeAdminWithRole($roleName);

            foreach (PermissionCatalog::ALL as $permission) {
                $expected = $roleName === 'owner'
                    || in_array($permission, PermissionCatalog::SYSTEM_ROLE_PERMISSIONS[$roleName] ?? [], true);

                $this->assertSame(
                    $expected,
                    $admin->can($permission),
                    "role {$roleName} / permission {$permission}"
                );
            }
        }
    }

    #[Test]
    public function c_t13_ad_manager_cannot_touch_owner_only_permissions(): void
    {
        $admin = $this->makeAdminWithRole('ad_manager');

        $this->assertTrue($admin->can('ads.edit'));
        $this->assertFalse($admin->can('ads.edit_locked'));
        $this->assertFalse($admin->can('users.ban'));
        $this->assertFalse($admin->can('roles.manage'));

        $owner = $this->makeAdminWithRole('owner');
        foreach (PermissionCatalog::OWNER_ONLY as $permission) {
            $this->assertTrue($owner->can($permission));
        }
    }

    #[Test]
    public function unknown_permissions_fail_closed_even_for_the_owner(): void
    {
        $owner = $this->makeAdminWithRole('owner');

        $this->assertFalse($owner->can('not.a.permission'));
    }

    #[Test]
    public function owner_privilege_contract_from_module_a_now_sees_the_owner(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $observer = $this->makeAdminWithRole('observer');

        $privilege = app(AdminPrivilege::class);
        $this->assertTrue($privilege->isOwner((int) $owner->id));
        $this->assertFalse($privilege->isOwner((int) $observer->id));
        $this->assertFalse($privilege->isOwner(null));
    }

    #[Test]
    public function c_t31_the_admin_route_set_is_locked_and_every_route_is_gated(): void
    {
        // pre-auth routes (including logout, which must ALWAYS work — same
        // exemption as the end-user logout) + own-account routes are the
        // ONLY permitted exceptions; every content route must carry
        // admin.permission (C §5, C-T31)
        $preAuth = ['admin/login', 'admin/two-factor/setup', 'admin/two-factor/challenge', 'admin/logout'];
        $ownAccount = [
            'admin', 'admin/account/password', 'admin/account',
            'admin/account/recovery-codes', 'admin/account/sessions/logout-others',
        ];

        $adminRoutes = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if ($uri === 'admin' || str_starts_with($uri, 'admin/')) {
                $adminRoutes[$uri] = $route;
            }
        }

        $expected = [
            'admin', 'admin/login', 'admin/two-factor/setup', 'admin/two-factor/challenge',
            'admin/logout', 'admin/account/password', 'admin/account',
            'admin/account/recovery-codes', 'admin/account/sessions/logout-others',
            'admin/admins', 'admin/admins/create', 'admin/admins',
            'admin/admins/{admin}/role', 'admin/admins/{admin}/disable',
            'admin/admins/{admin}/enable', 'admin/admins/{admin}/2fa-reset',
            'admin/admins/{admin}/logout-sessions', 'admin/audit',
            'admin/settings', 'admin/settings/history',
            'admin/users', 'admin/users/{publicId}',
            'admin/users/{publicId}/timeline', 'admin/users/{publicId}/phone-reveal',
            'admin/users/{publicId}/notes', 'admin/users/{publicId}/suspend',
            'admin/users/{publicId}/unsuspend', 'admin/users/{publicId}/ban',
            'admin/users/{publicId}/type',
            // US-ADM-02: the manual account creation (users.create)
            'admin/users/create',
            // C §10.1/§10.2 (S8): the ad review queue and the ad list
            'admin/ads/review', 'admin/ads/review/{ad}',
            'admin/ads/review/{ad}/approve', 'admin/ads/review/{ad}/reject',
            'admin/ads/review/{ad}/release',
            'admin/ads', 'admin/ads/{ad}', 'admin/ads/{ad}/edit',
            'admin/ads/{ad}/suspend', 'admin/ads/{ad}/unsuspend',
            // US-ADM-01: an admin opens an ad on behalf of a user (ads.create_for_user)
            'admin/ads/create',
            // S14 (M §7.4): the money side — orders, manual refund, the entitlement grant/revoke
            'admin/orders', 'admin/orders/{order}/refund',
            'admin/ads/{ad}/entitlements', 'admin/entitlements/{entitlement}/revoke',
            // P section 10.6 (US-C-27): the blog management — every route is gated
            'admin/blog', 'admin/blog/create', 'admin/blog/categories',
            'admin/blog/categories/{category}/toggle', 'admin/blog/{post}',
            'admin/blog/{post}/edit', 'admin/blog/{post}/preview',
            'admin/blog/{post}/publish', 'admin/blog/{post}/archive',
            'admin/blog/{post}/restore',
        ];
        $this->assertSame([], array_values(array_diff(array_keys($adminRoutes), $expected)),
            'a new admin route was added without updating the C-T31 gate scan');

        foreach ($adminRoutes as $uri => $route) {
            $middleware = (array) $route->middleware();

            if (in_array($uri, $preAuth, true)) {
                continue; // reachable before 2FA by design
            }

            $this->assertContains('admin.auth', $middleware, "route {$uri} must be behind admin.auth");
            if (! in_array($uri, $ownAccount, true)) {
                // the gate may be parametrized: admin.permission:users.view etc.
                $carriesPermission = false;
                foreach ($middleware as $entry) {
                    if ($entry === 'admin.permission' || str_starts_with((string) $entry, 'admin.permission:')) {
                        $carriesPermission = true;
                    }
                }
                $this->assertTrue($carriesPermission, "route {$uri} must carry admin.permission");
            }
        }
    }

    #[Test]
    public function http_access_follows_the_roles_for_the_home_route(): void
    {
        $observer = $this->makeAdminWithRole('observer');
        $cookie = $this->loginSession($observer);
        $this->withCookie(AdminAuth::COOKIE, $cookie)->get('/admin')->assertOk();
    }

    // ---- helpers ----

    private function makeAdminWithRole(string $roleName): Admin
    {
        $admin = Admin::create([
            'name' => 'ادمین آزمون',
            'email' => $roleName.'-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole($roleName);

        return $admin->fresh();
    }

    private function loginSession(Admin $admin): string
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        $done = $this->post('/admin/two-factor/challenge', ['code' => $code])
            ->assertRedirect(route('admin.home'));

        $cookie = (string) ($done->getCookie(AdminAuth::COOKIE)?->getValue() ?? '');
        $this->assertNotSame('', $cookie);

        return $cookie;
    }
}
