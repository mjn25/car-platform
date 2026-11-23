<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\RecoveryCodes;
use App\Modules\Admin\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.16 (C15 «حساب من») — US-C-15: تغییر رمز، تولید مجدد کدهای بازیابی
 * با Re-auth، فهرست نشست‌ها و خروج از بقیه؛ تاریخچه ورود خودم.
 * تست‌های سند: C-T07، C-T10 (و C §6.3 برای نشست‌ها).
 */
final class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function c_t07_password_change_requires_current_password_and_policy_and_logs_critical_audit(): void
    {
        $admin = $this->makeConfirmedAdmin();
        $sid = $this->loginSession($admin);

        // wrong current password → rejected, nothing changed
        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post('/admin/account/password', [
                'current_password' => 'Wrong!Pass12345',
                'new_password' => 'N3w-Secret-Passphrase',
                'new_password_confirmation' => 'N3w-Secret-Passphrase',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue(password_verify('Correct!Pass2026', (string) $admin->fresh()->password));
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'admin.password_changed']);

        // policy violation → rejected
        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post('/admin/account/password', [
                'current_password' => 'Correct!Pass2026',
                'new_password' => 'short',
                'new_password_confirmation' => 'short',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // valid change → success, ALL sessions revoked, audit row written
        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post('/admin/account/password', [
                'current_password' => 'Correct!Pass2026',
                'new_password' => 'N3w-Secret-Passphrase',
                'new_password_confirmation' => 'N3w-Secret-Passphrase',
            ])
            ->assertRedirect(route('admin.login.form'));

        $this->assertSame(0, DB::table('admin_sessions')->where('admin_id', $admin->id)->count());
        $this->assertTrue(password_verify('N3w-Secret-Passphrase', (string) $admin->fresh()->password));
        // criticality lives in the event catalog (fail-closed), not in a column
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.password_changed',
            'actor_type' => 'admin',
            'actor_id' => $admin->id,
        ]);
    }

    #[Test]
    public function c_t07_must_change_password_blocks_every_route_except_password_and_logout(): void
    {
        $admin = $this->makeConfirmedAdmin(['must_change_password' => true]);
        $sid = $this->loginSession($admin);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->get('/admin')->assertRedirect(route('admin.password.form'));
        $cookie->get('/admin/account')->assertRedirect(route('admin.password.form'));
        $cookie->get('/admin/account/password')->assertOk(); // the only page that stays open
        $cookie->post('/admin/account/recovery-codes', ['current_password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.password.form'));
    }

    #[Test]
    public function c_t10_recovery_code_regeneration_requires_reauth_and_shows_hashed_codes_once(): void
    {
        $admin = $this->makeConfirmedAdmin();
        $sid = $this->loginSession($admin);

        // expire the re-auth window (admin.reauth_minutes = 10)
        $this->backdateReauth($sid);

        // no password → rejected
        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post('/admin/account/recovery-codes', [])
            ->assertRedirect()
            ->assertSessionHas('error');

        // old codes still active before regeneration
        $old = RecoveryCodes::generate();
        $admin->forceFill(['two_factor_recovery_codes' => $old['hashes']])->save();

        // with the current password → new codes shown exactly once
        $response = $this->withCookie(AdminAuth::COOKIE, $sid)
            ->post('/admin/account/recovery-codes', ['current_password' => 'Correct!Pass2026']);
        $response->assertOk();

        preg_match_all('/[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}/', $response->getContent(), $m);
        $shown = $m[0];
        $this->assertCount(RecoveryCodes::COUNT, $shown);

        // stored as sha256 hashes only — no plaintext in the database
        $stored = (array) $admin->fresh()->two_factor_recovery_codes;
        $this->assertCount(RecoveryCodes::COUNT, $stored);
        foreach ($stored as $hash) {
            $this->assertNotContains($hash, $old['hashes']); // replaced, not appended
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $hash);
        }

        // the old codes no longer work, a NEW code does (one-time use)
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $this->post('/admin/two-factor/challenge', ['recovery_code' => $old['plain'][0]])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $this->post('/admin/two-factor/challenge', ['recovery_code' => $shown[0]])
            ->assertRedirect(route('admin.home'));

        // and the same code cannot be consumed twice
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $this->post('/admin/two-factor/challenge', ['recovery_code' => $shown[0]])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    #[Test]
    public function c_6_3_logout_others_destroys_every_session_except_the_current_one(): void
    {
        $admin = $this->makeConfirmedAdmin();
        $current = $this->loginSession($admin);

        // a second session of the same admin (as if signed in elsewhere)
        $other = 'other-session-id-1234567890';
        DB::table('admin_sessions')->insert([
            'id' => $other,
            'admin_id' => $admin->id,
            'ip' => '203.0.113.9',
            'last_activity' => now('UTC'),
            'reauth_at' => now('UTC'),
            'created_at' => now('UTC'),
        ]);

        $this->withCookie(AdminAuth::COOKIE, $current)
            ->post('/admin/account/sessions/logout-others')
            ->assertRedirect(route('admin.account'));

        $this->assertDatabaseMissing('admin_sessions', ['id' => $other]);
        $this->assertDatabaseHas('admin_sessions', ['id' => $current]);

        // the current session still works
        $this->withCookie(AdminAuth::COOKIE, $current)->get('/admin')->assertOk();
        // the other one is dead
        $this->withCookie(AdminAuth::COOKIE, $other)->get('/admin')->assertRedirect(route('admin.login.form'));
    }

    #[Test]
    public function account_page_lists_sessions_and_own_login_history(): void
    {
        $admin = $this->makeConfirmedAdmin();
        $sid = $this->loginSession($admin);

        $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin/account')
            ->assertOk()
            ->assertSee(__('admin.account.sessions_title'))
            ->assertSee(__('admin.account.history_title'));
    }

    // ---- helpers ----

    private function makeConfirmedAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'ادمین آزمون',
            'email' => 'account-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ], $overrides))->fresh();
    }

    private function loginSession(Admin $admin): string
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        // first hop is always /admin; the must_change redirect happens on it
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
