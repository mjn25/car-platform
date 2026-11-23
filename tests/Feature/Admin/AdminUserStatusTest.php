<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.3/B §6.B7 — US-C-10: suspend, unsuspend and ban. Permissions per
 * matrix (users.suspend for admin actions, users.ban ★ owner-only with
 * Re-auth), public + internal reasons, sessions destroyed on every change
 * (B-T26), no bulk endpoints (C-T20), user type change owner-only.
 */
final class AdminUserStatusTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function c_t13_ad_manager_cannot_suspend_or_ban(): void
    {
        $user = $this->makeUser();
        $adManager = $this->makeAdminWithRole('ad_manager');
        $sid = $this->loginSession($adManager);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/users/'.$user->public_id.'/suspend', [
            'reason_public' => 'متن دلیل عمومی',
            'reason' => 'دلیل داخلی کامل برای تعلیق حساب',
        ])->assertForbidden();
        $cookie->post('/admin/users/'.$user->public_id.'/ban', [
            'reason_public' => 'متن دلیل عمومی',
            'reason' => 'دلیل داخلی کامل برای مسدودی حساب',
            'current_password' => 'Correct!Pass2026',
        ])->assertForbidden();

        $this->assertSame('active', $user->fresh()->status);
    }

    #[Test]
    public function c_t15_suspend_requires_both_reasons_and_destroys_sessions(): void
    {
        $user = $this->makeUser();
        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);
        $this->giveUserSession($user, 'user-session-0000000001');

        // missing public reason → validation rejects
        $cookie->post('/admin/users/'.$user->public_id.'/suspend', [
            'reason' => 'دلیل داخلی کامل برای تعلیق حساب',
        ])->assertRedirect()->assertSessionHasErrors(['reason_public']);
        $this->assertSame('active', $user->fresh()->status);

        // internal reason shorter than 10 chars → rejected
        $cookie->post('/admin/users/'.$user->public_id.'/suspend', [
            'reason_public' => 'متن دلیل عمومی',
            'reason' => 'کوتاه',
        ])->assertRedirect()->assertSessionHas('error');

        // valid → suspended, sessions gone, critical audit with from/to
        $cookie->post('/admin/users/'.$user->public_id.'/suspend', [
            'reason_public' => 'دسترسی موقتاً به‌دلیل بررسی تخلف متوقف شد.',
            'reason' => 'دلیل داخلی کامل برای تعلیق حساب آزمون',
        ])->assertRedirect(route('admin.users.file', $user->public_id));

        $this->assertSame('suspended', $user->fresh()->status);
        $this->assertSame('دسترسی موقتاً به‌دلیل بررسی تخلف متوقف شد.', $user->fresh()->status_reason_public);
        $this->assertDatabaseMissing('sessions', ['id' => 'user-session-0000000001']);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'user.status_changed',
            'actor_type' => 'admin',
            'actor_id' => $support->id,
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);
    }

    #[Test]
    public function unsuspend_returns_suspended_users_to_active(): void
    {
        $user = $this->makeUser(['status' => 'suspended']);
        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/users/'.$user->public_id.'/unsuspend', [
            'reason' => 'رفع تعلیق پس از رفع تخلف و هماهنگی لازم',
        ])->assertRedirect(route('admin.users.file', $user->public_id));

        $this->assertSame('active', $user->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'user.status_changed', 'subject_id' => $user->id]);
    }

    #[Test]
    public function c_t13_c_t15_ban_is_owner_only_with_reauth(): void
    {
        $user = $this->makeUser();
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);
        $this->giveUserSession($user, 'user-session-0000000002');

        // expired re-auth window without the current password → rejected (C-T16)
        $this->backdateReauth($sid);
        $cookie->post('/admin/users/'.$user->public_id.'/ban', [
            'reason_public' => 'متن دلیل عمومی مسدودی',
            'reason' => 'دلیل داخلی کامل برای مسدودی دائم حساب',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame('active', $user->fresh()->status);

        // with the current password → banned, sessions destroyed
        $cookie->post('/admin/users/'.$user->public_id.'/ban', [
            'reason_public' => 'متن دلیل عمومی مسدودی',
            'reason' => 'دلیل داخلی کامل برای مسدودی دائم حساب',
            'current_password' => 'Correct!Pass2026',
        ])->assertRedirect(route('admin.users.file', $user->public_id));

        $this->assertSame('banned', $user->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['id' => 'user-session-0000000002']);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'user.status_changed',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
            'subject_id' => $user->id,
        ]);
    }

    #[Test]
    public function lifting_a_ban_to_suspended_is_owner_only(): void
    {
        $user = $this->makeUser(['status' => 'banned']);

        // support has users.suspend but NOT users.ban → 403 on a banned user
        $support = $this->makeAdminWithRole('support');
        $sidS = $this->loginSession($support);
        $this->withCookie(AdminAuth::COOKIE, $sidS)
            ->post('/admin/users/'.$user->public_id.'/unsuspend', [
                'reason' => 'تلاش پشتیبان برای رفع مسدودی باید رد شود',
            ])->assertForbidden();

        // owner with Re-auth → banned to suspended (B7 row)
        $owner = $this->makeAdminWithRole('owner');
        $sidO = $this->loginSession($owner);
        $this->withCookie(AdminAuth::COOKIE, $sidO)
            ->post('/admin/users/'.$user->public_id.'/unsuspend', [
                'reason' => 'رفع مسدودی دائم به تعلیق پس از رسیدگی',
                'current_password' => 'Correct!Pass2026',
            ])->assertRedirect(route('admin.users.file', $user->public_id));

        $this->assertSame('suspended', $user->fresh()->status);
    }

    #[Test]
    public function type_change_is_owner_only_with_reauth_and_logs(): void
    {
        $user = $this->makeUser();
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/users/'.$user->public_id.'/type', [
            'type' => 'showroom',
            'reason' => 'تبدیل حساب شخصی به نمایشگاه پس از استعلام',
        ])->assertRedirect(route('admin.users.file', $user->public_id));

        $this->assertSame('showroom', $user->fresh()->type);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'user.type_changed',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
            'subject_id' => $user->id,
        ]);

        // support has no users.change_type → 403
        $support = $this->makeAdminWithRole('support');
        $sidS = $this->loginSession($support);
        $this->withCookie(AdminAuth::COOKIE, $sidS)
            ->post('/admin/users/'.$user->public_id.'/type', [
                'type' => 'broker',
                'reason' => 'تلاش پشتیبان برای تغییر نوع باید رد شود',
            ])->assertForbidden();
    }

    #[Test]
    public function c_t20_there_is_no_bulk_status_route(): void
    {
        $bulkRoutes = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (str_starts_with($uri, 'admin/users') && str_contains($uri, 'bulk')) {
                $bulkRoutes[] = $uri;
            }
        }
        $this->assertSame([], $bulkRoutes, 'bulk user status operations must not exist (C-T20)');
    }

    // ---- helpers ----

    private function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'کاربر آزمون',
            'phone' => '0912'.sprintf('%07d', random_int(0, 9999999)),
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => 'active',
        ], $overrides))->fresh();
    }

    private function giveUserSession(User $user, string $sessionId): void
    {
        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '203.0.113.10',
            'user_agent' => 'TestUA',
            'payload' => base64_encode('x'),
            'last_activity' => time(),
        ]);
    }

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

    private function backdateReauth(string $sid): void
    {
        DB::table('admin_sessions')->where('id', $sid)->update([
            'reauth_at' => now('UTC')->subMinutes(11),
        ]);
    }
}
