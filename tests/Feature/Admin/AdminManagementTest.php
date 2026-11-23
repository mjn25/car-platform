<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.15 (C14) — US-C-14: admin management (owner only). Create with a
 * one-time temporary password + must_change_password, role change, disable /
 * enable, 2FA reset — each with Re-auth + reason; the owner can never
 * disable/demote THEMSELVES and at least one active owner always remains
 * (C-T14, C-T29; C-T15/C-T16 for the re-auth + reason gate).
 */
final class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function non_owner_roles_cannot_reach_the_admin_management_pages(): void
    {
        $adManager = $this->makeAdminWithRole('ad_manager');
        $sid = $this->loginSession($adManager);

        $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin/admins')->assertForbidden();
        $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin/admins/create')->assertForbidden();
    }

    #[Test]
    public function c_t29_owner_creates_admin_with_a_one_time_temporary_password_and_must_change_flag(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->get('/admin/admins/create')->assertOk();

        $response = $cookie->post('/admin/admins', [
            'name' => 'Support Admin',
            'email' => 'support-admin@example.com',
            'role' => 'support',
        ])->assertOk();

        // the temporary password is displayed exactly once, never stored in plaintext
        preg_match('/[0-9a-f]{16}/', $response->getContent(), $m);
        $tempPassword = $m[0] ?? '';
        $this->assertNotSame('', $tempPassword);

        $created = Admin::where('email', 'support-admin@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue(password_verify($tempPassword, (string) $created->password));
        $this->assertStringNotContainsString($tempPassword, (string) $created->getRawOriginal('password'));
        $this->assertTrue($created->must_change_password);
        $this->assertSame(['support'], $created->roleNames());
        $this->assertSame((int) $owner->id, (int) $created->created_by_admin_id);

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.created',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
            'subject_type' => 'admin',
            'subject_id' => $created->id,
        ]);

        // duplicate email is rejected
        $cookie->post('/admin/admins', [
            'name' => 'Second',
            'email' => 'support-admin@example.com',
            'role' => 'support',
        ])->assertRedirect()->assertSessionHas('error');

        // an unknown role fails closed
        $cookie->post('/admin/admins', [
            'name' => 'Third',
            'email' => 'third-admin@example.com',
            'role' => 'super_admin_extra',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseMissing('admins', ['email' => 'third-admin@example.com']);
    }

    #[Test]
    public function c_t14_owner_cannot_disable_or_demote_themselves(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $reason = ['reason' => 'self protection guard test', 'current_password' => 'Correct!Pass2026'];

        $cookie->post("/admin/admins/{$owner->id}/disable", $reason)->assertRedirect()->assertSessionHas('error');
        $this->assertSame('active', $owner->fresh()->status);

        $cookie->post("/admin/admins/{$owner->id}/role", $reason + ['role' => 'support'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(['owner'], $owner->fresh()->roleNames());
    }

    #[Test]
    public function c_t14_the_last_active_owner_cannot_be_disabled_or_demoted(): void
    {
        $ownerA = $this->makeAdminWithRole('owner');
        $ownerB = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($ownerA);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);
        $reason = ['reason' => 'at least one owner must stay active', 'current_password' => 'Correct!Pass2026'];

        // disabling owner B is fine while owner A remains
        $cookie->post("/admin/admins/{$ownerB->id}/disable", $reason)->assertRedirect(route('admin.admins'));
        $this->assertSame('disabled', $ownerB->fresh()->status);

        // now owner A is the LAST active owner — demoting them is rejected
        $cookie->post("/admin/admins/{$ownerA->id}/role", $reason + ['role' => 'support'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(['owner'], $ownerA->fresh()->roleNames());
    }

    #[Test]
    public function c_t15_c_t16_disable_requires_a_fresh_reauth_and_a_reason_of_10_chars(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $target = $this->makeAdminWithRole('blogger');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        // short reason → rejected
        $cookie->post("/admin/admins/{$target->id}/disable", ['reason' => 'short', 'current_password' => 'Correct!Pass2026'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('active', $target->fresh()->status);

        // expired re-auth window without the current password → rejected (C-T16)
        $this->backdateReauth($sid);
        $cookie->post("/admin/admins/{$target->id}/disable", ['reason' => 'policy violation of the blogger account rules'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('active', $target->fresh()->status);

        // correct password + reason → disabled, sessions destroyed, audit row
        DB::table('admin_sessions')->insert([
            'id' => 'target-session-0000000001',
            'admin_id' => $target->id,
            'ip' => '203.0.113.5',
            'last_activity' => now('UTC'),
            'reauth_at' => now('UTC'),
            'created_at' => now('UTC'),
        ]);

        $cookie->post("/admin/admins/{$target->id}/disable", [
            'reason' => 'policy violation of the blogger account rules',
            'current_password' => 'Correct!Pass2026',
        ])->assertRedirect(route('admin.admins'));

        $this->assertSame('disabled', $target->fresh()->status);
        $this->assertDatabaseMissing('admin_sessions', ['id' => 'target-session-0000000001']);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.disabled',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
            'subject_type' => 'admin',
            'subject_id' => $target->id,
        ]);
    }

    #[Test]
    public function role_change_logs_from_to_and_takes_effect_immediately(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $target = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($owner);

        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post("/admin/admins/{$target->id}/role", [
                'reason' => 'promotion to ad management role approved',
                'current_password' => 'Correct!Pass2026',
                'role' => 'ad_manager',
            ])->assertRedirect(route('admin.admins'));

        $this->assertSame(['ad_manager'], $target->fresh()->roleNames());
        $meta = DB::table('audit_logs')->where('event_type', 'admin.role_changed')->value('meta');
        $decoded = (array) json_decode((string) $meta, true);
        $this->assertSame('support', $decoded['from']);
        $this->assertSame('ad_manager', $decoded['to']);
    }

    #[Test]
    public function c_t14_two_factor_reset_clears_2fa_and_sessions_and_forces_reenrollment(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $target = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($owner);

        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post("/admin/admins/{$target->id}/2fa-reset", [
                'reason' => 'suspected compromised authenticator device',
                'current_password' => 'Correct!Pass2026',
            ])->assertRedirect(route('admin.admins'));

        $fresh = $target->fresh();
        $this->assertNull($fresh->two_factor_secret);
        $this->assertNull($fresh->two_factor_confirmed_at);
        $this->assertNull($fresh->two_factor_recovery_codes);
        $this->assertSame(0, DB::table('admin_sessions')->where('admin_id', $target->id)->count());
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.2fa_reset',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
            'subject_type' => 'admin',
            'subject_id' => $target->id,
        ]);

        // next login goes through enrollment again
        $this->post('/admin/login', ['email' => $fresh->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.setup.form'));
    }

    #[Test]
    public function enable_restores_a_disabled_admin_and_logs_the_action(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $target = $this->makeAdminWithRole('support');
        $target->forceFill(['status' => Admin::STATUS_DISABLED])->save();
        $sid = $this->loginSession($owner);

        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post("/admin/admins/{$target->id}/enable", [
                'reason' => 'reinstated after clarification with the admin',
                'current_password' => 'Correct!Pass2026',
            ])->assertRedirect(route('admin.admins'));

        $this->assertSame('active', $target->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.enabled',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
            'subject_type' => 'admin',
            'subject_id' => $target->id,
        ]);
    }

    #[Test]
    public function logout_sessions_of_another_admin_requires_reauth_and_reason(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $target = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($owner);

        DB::table('admin_sessions')->insert([
            'id' => 'target-session-0000000002',
            'admin_id' => $target->id,
            'ip' => '203.0.113.6',
            'last_activity' => now('UTC'),
            'reauth_at' => now('UTC'),
            'created_at' => now('UTC'),
        ]);

        // no reason → rejected
        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post("/admin/admins/{$target->id}/logout-sessions", ['current_password' => 'Correct!Pass2026'])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('admin_sessions', ['id' => 'target-session-0000000002']);

        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post("/admin/admins/{$target->id}/logout-sessions", [
                'reason' => 'forced sign-out for the account handover',
                'current_password' => 'Correct!Pass2026',
            ])->assertRedirect(route('admin.admins'));

        $this->assertDatabaseMissing('admin_sessions', ['id' => 'target-session-0000000002']);
    }

    #[Test]
    public function admins_list_shows_role_status_2fa_and_last_login(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);

        $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin/admins')
            ->assertOk()
            ->assertSee(__('admin.management.column_status'))
            ->assertSee($owner->email);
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

    private function backdateReauth(string $sid): void
    {
        DB::table('admin_sessions')->where('id', $sid)->update([
            'reauth_at' => now('UTC')->subMinutes(11),
        ]);
    }
}
