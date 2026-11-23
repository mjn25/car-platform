<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\PasswordPolicy;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Audit\EventCatalog;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §6 / C-T01/T02/T05/T07/T09/T10: احراز ادمین — رمز + 2FA اجباری،
 * قفل ورود، allowlist، سیاست رمز، دستور create-owner، کدهای بازیابی.
 */
final class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function c_t09_create_owner_command_builds_owner_without_any_fixed_password(): void
    {
        $this->artisan('admin:create-owner')
            ->expectsQuestion('ایمیل مالک', 'owner@example.com')
            ->expectsQuestion('رمز مالک (حداقل 12 نویسه؛ رمزهای رایج پذیرفته نمی‌شود)', 'Secret!2026Strong')
            ->expectsQuestion('تکرار رمز', 'Secret!2026Strong')
            ->assertExitCode(0);

        $admin = Admin::where('email', 'owner@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertStringStartsWith('$2y$', $admin->getRawOriginal('password'));
        $this->assertTrue($admin->isOwner());
        $this->assertTrue($admin->can('users.ban'));

        // critical audit row with the role
        $row = DB::table('audit_logs')->where('event_type', 'admin.created')->first();
        $this->assertNotNull($row);
        $this->assertTrue(EventCatalog::isCritical('admin.created'));
        $this->assertStringContainsString('owner', (string) $row->meta);

        // C-T09: no fixed admin password exists anywhere in the env template
        $envExample = (string) file_get_contents(base_path('.env.example'));
        $this->assertStringNotContainsString('ADMIN_PASSWORD', $envExample);
        $this->assertDatabaseCount('admins', 1);
    }

    #[Test]
    public function c_t09_create_owner_rejects_weak_and_common_passwords(): void
    {
        $this->artisan('admin:create-owner')
            ->expectsQuestion('ایمیل مالک', 'owner@example.com')
            ->expectsQuestion('رمز مالک (حداقل 12 نویسه؛ رمزهای رایج پذیرفته نمی‌شود)', '123456789012')
            ->expectsQuestion('تکرار رمز', '123456789012')
            ->assertExitCode(1);

        $this->artisan('admin:create-owner')
            ->expectsQuestion('ایمیل مالک', 'owner@example.com')
            ->expectsQuestion('رمز مالک (حداقل 12 نویسه؛ رمزهای رایج پذیرفته نمی‌شود)', 'کوتاه')
            ->expectsQuestion('تکرار رمز', 'کوتاه')
            ->assertExitCode(1);

        $this->assertDatabaseCount('admins', 0);
    }

    #[Test]
    public function c_t07_password_policy_rejects_short_and_common(): void
    {
        $this->assertNotSame([], PasswordPolicy::violations('12345678901'));
        $this->assertNotSame([], PasswordPolicy::violations('password123456'));
        $this->assertSame([], PasswordPolicy::violations('Strong!Passphrase2026'));
    }

    #[Test]
    public function c_t01_correct_password_without_2fa_reaches_no_panel_page(): void
    {
        $admin = $this->makeAdmin();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.setup.form'));

        // with only the pending state, the panel is closed
        $this->get('/admin')->assertRedirect(route('admin.2fa.setup.form'));
        $this->assertSame(0, DB::table('admin_sessions')->count());
    }

    #[Test]
    public function c_t02_login_locks_after_max_failures_identically_for_any_email(): void
    {
        $admin = $this->makeAdmin();
        $max = (int) Settings::get('admin.login_max_failures');

        // BEFORE the shared IP limit is exhausted: identical message for
        // existing and nonexistent emails (C-T02)
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertSessionHas('error', __('admin.invalid_credentials'));
        $this->post('/admin/login', ['email' => 'ghost@example.com', 'password' => 'wrong-password'])
            ->assertSessionHas('error', __('admin.invalid_credentials'));

        // exhaust the limit for the shared IP
        for ($i = 0; $i < $max; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password']);
        }

        // locked: even the CORRECT password is rejected with the lock message
        $locked = $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026']);
        $lockedMessage = $locked->getSession()->get('error');
        $this->assertNotSame(__('admin.invalid_credentials'), $lockedMessage);

        // and the IP lock applies to any other email as well
        $this->post('/admin/login', ['email' => 'ghost2@example.com', 'password' => 'wrong-password'])
            ->assertSessionHas('error', $lockedMessage);
    }

    #[Test]
    public function c_t05_ip_allowlist_outside_returns_404_even_with_valid_credentials(): void
    {
        $owner = $this->makeAdmin();
        $owner->assignRole('owner');

        Settings::set('admin.ip_allowlist', ['10.9.9.9'], (int) $owner->id, 'allowlist for this test', true);

        $this->get('/admin/login')->assertNotFound();
        $this->post('/admin/login', ['email' => $owner->email, 'password' => 'Correct!Pass2026'])
            ->assertNotFound();

        Settings::set('admin.ip_allowlist', [], (int) $owner->id, 'allowlist reset after test', true);
        $this->get('/admin/login')->assertOk();
    }

    #[Test]
    public function c_t10_recovery_codes_are_hashed_and_one_time_only(): void
    {
        $admin = $this->makeAdmin();
        $codes = $this->loginThroughEnrollment($admin);

        $row = DB::table('admins')->where('id', $admin->id)->first();
        $stored = (array) json_decode((string) $row->two_factor_recovery_codes, true);
        $this->assertCount(8, $stored);
        foreach ($stored as $hash) {
            $this->assertSame(64, strlen((string) $hash));
            $this->assertNotContains($hash, $codes);
        }
        $this->assertStringNotContainsString($codes[0], (string) $row->two_factor_recovery_codes);

        // logout and log back in with a RECOVERY code
        $this->withAdminCookie($this->loginThroughChallenge($admin))->post('/admin/logout');

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));

        $this->post('/admin/two-factor/challenge', ['code' => null, 'recovery_code' => $codes[0]])
            ->assertRedirect(route('admin.home'));

        // the code was consumed: the same code never works again (C-T10)
        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026']);
        $this->post('/admin/two-factor/challenge', ['code' => null, 'recovery_code' => $codes[0]])
            ->assertSessionHas('error');
    }

    #[Test]
    public function totp_matches_rfc6238_vectors_and_accepts_the_neighbor_step(): void
    {
        // RFC 6238 Appendix B (SHA1), secret = '12345678901234567890'
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', Totp::atTime($secret, 59));
        $this->assertSame('081804', Totp::atTime($secret, 1111111109));
        $this->assertSame('005924', Totp::atTime($secret, 1234567890));

        // ±1 step accepted, ±2 not (verify compares against the CURRENT time)
        $now = time();
        $code = Totp::atTime($secret, $now);
        $this->assertTrue(Totp::verify($secret, $code));
        $this->assertTrue(Totp::verify($secret, Totp::atTime($secret, $now + 30)));
        $this->assertFalse(Totp::verify($secret, Totp::atTime($secret, $now + 90)));
        $this->assertFalse(Totp::verify($secret, '12345'));

        // Persian digits normalize (B §3.1)
        $persian = strtr($code, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
        $this->assertNotSame($code, $persian);
        $this->assertTrue(Totp::verify($secret, $persian));
    }

    // ---- helpers ----

    private function makeAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'ادمین آزمون',
            'email' => 'admin-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
        ], $overrides));
    }

    /** Full enrollment login: password → setup (secret generated) → confirm code → home. */
    private function loginThroughEnrollment(Admin $admin): array
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.setup.form'));

        $this->get(route('admin.2fa.setup.form'))->assertOk();

        $secret = (string) $admin->fresh()->two_factor_secret;
        $codes = [];
        $response = $this->post(route('admin.2fa.setup'), ['code' => Totp::atTime($secret, time())]);

        preg_match_all('/<code>([A-Z2-9]{4}-[A-Z2-9]{4})<\/code>/u', (string) $response->getContent(), $matches);
        $codes = $matches[1];
        $this->assertCount(8, $codes);

        return $codes;
    }

    /** Password → challenge with a fresh TOTP code → home; returns the session cookie value. */
    private function loginThroughChallenge(Admin $admin): string
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));

        $secret = (string) $admin->fresh()->two_factor_secret;
        $response = $this->post('/admin/two-factor/challenge', ['code' => Totp::atTime($secret, time())])
            ->assertRedirect(route('admin.home'));

        $cookie = (string) ($response->getCookie(AdminAuth::COOKIE)?->getValue() ?? '');
        $this->assertNotSame('', $cookie, 'the admin_session cookie must be set on login');

        return $cookie;
    }

    private function withAdminCookie(string $cookie): self
    {
        return $this->withCookie(AdminAuth::COOKIE, $cookie);
    }
}
