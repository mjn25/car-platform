<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.12 (C9) — US-C-11: site settings. Grouped registry keys with Persian
 * labels, min/max enforcement, mandatory reason, history per key, critical
 * audit (from Settings::set) and Re-auth + confirmation for sensitive keys
 * (C-T25). Ad manager may VIEW only; support/observer see nothing.
 */
final class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_role_matrix_controls_view_and_edit(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin/settings')->assertOk();
        $this->assertDatabaseMissing('settings', ['key' => 'otp.expire_seconds']);

        // ad manager: view allowed (settings.view), save forbidden (settings.edit ★)
        $adManager = $this->makeAdminWithRole('ad_manager');
        $sid2 = $this->loginSession($adManager);
        $cookie2 = $this->withCookie(AdminAuth::COOKIE, $sid2);
        $cookie2->get('/admin/settings')->assertOk();
        $cookie2->post('/admin/settings', ['reason' => 'attempting to change a setting value here'])
            ->assertForbidden();

        foreach (['support', 'observer'] as $role) {
            $admin = $this->makeAdminWithRole($role);
            $sidN = $this->loginSession($admin);
            $this->withCookie(AdminAuth::COOKIE, $sidN)->get('/admin/settings')->assertForbidden();
        }
    }

    #[Test]
    public function c_t25_out_of_range_value_is_rejected_without_history(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/settings', [
            'otp_expire_seconds' => '9999', // max is 600
            'reason' => 'widening the otp code lifetime for testing purposes',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame(120, Settings::get('otp.expire_seconds'));
        $this->assertDatabaseMissing('settings_history', ['key' => 'otp.expire_seconds']);
        $this->assertDatabaseMissing('settings', ['key' => 'otp.expire_seconds']);
    }

    #[Test]
    public function c_t25_save_requires_a_reason_of_at_least_10_chars(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/settings', [
            'otp_expire_seconds' => '180',
            'reason' => 'short',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(120, Settings::get('otp.expire_seconds'));
    }

    #[Test]
    public function c_t25_valid_change_is_saved_with_history_and_critical_audit(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/settings', [
            'otp_expire_seconds' => '180',
            'reason' => 'raising the code lifetime to three minutes',
        ])->assertRedirect(route('admin.settings'));

        $this->assertSame(180, Settings::get('otp.expire_seconds'));
        $this->assertDatabaseHas('settings', ['key' => 'otp.expire_seconds']);
        $this->assertDatabaseHas('settings_history', [
            'key' => 'otp.expire_seconds',
            'old_value' => '120',
            'new_value' => '180',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'settings.changed',
            'actor_type' => 'admin',
            'actor_id' => $owner->id,
        ]);

        // submitting the SAME value again writes no history row
        $cookie->post('/admin/settings', [
            'otp_expire_seconds' => '180',
            'reason' => 'resubmitting the identical value on purpose',
        ])->assertRedirect(route('admin.settings'));
        $this->assertSame(1, DB::table('settings_history')->where('key', 'otp.expire_seconds')->count());
    }

    #[Test]
    public function c_t25_sensitive_key_requires_reauth_and_explicit_confirmation(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        // expired re-auth window without the current password → rejected
        $this->backdateReauth($sid);
        $cookie->post('/admin/settings', [
            'payments_enabled' => '1',
            'second_confirm' => '1',
            'reason' => 'enabling payments after the gateway contract signed',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertFalse(Settings::get('payments.enabled'));

        // with the current password + explicit confirmation → saved
        $cookie->post('/admin/settings', [
            'payments_enabled' => '1',
            'second_confirm' => '1',
            'current_password' => 'Correct!Pass2026',
            'reason' => 'enabling payments after the gateway contract signed',
        ])->assertRedirect(route('admin.settings'));
        $this->assertTrue(Settings::get('payments.enabled'));
        $this->assertDatabaseHas('settings_history', ['key' => 'payments.enabled', 'new_value' => 'true']);
    }

    #[Test]
    public function the_history_page_shows_old_new_and_reason(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->post('/admin/settings', [
            'otp_expire_seconds' => '240',
            'reason' => 'four minute codes for the support team window',
        ])->assertRedirect(route('admin.settings'));

        $cookie->get('/admin/settings/history?key=otp.expire_seconds')
            ->assertOk()
            ->assertSee('otp.expire_seconds')
            ->assertSee('four minute codes for the support team window');

        // unknown key → 404
        $cookie->get('/admin/settings/history?key=not.a.key')->assertNotFound();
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
