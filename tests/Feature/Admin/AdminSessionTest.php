<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §5.2/§6.3 / C-T03/T04/T06/T08: نشست جدا ادمین — جدول و کوکی جدا از
 * کاربران، بی‌فعالیتی/عمر، اخراج ادمین غیرفعال، جداسازی گارد.
 */
final class AdminSessionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function c_t03_admin_sessions_live_in_their_own_table_with_their_own_cookie(): void
    {
        $admin = $this->makeConfirmedAdmin();

        $response = $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        $done = $this->post('/admin/two-factor/challenge', ['code' => $code])
            ->assertRedirect(route('admin.home'));

        // cookie name is the SEPARATE admin_session cookie
        $cookie = $done->getCookie(AdminAuth::COOKIE);
        $this->assertNotNull($cookie);
        $this->assertSame(40, strlen((string) $cookie->getValue()));

        // the row lives in admin_sessions, NOT in the end-user sessions table
        $row = DB::table('admin_sessions')->where('admin_id', $admin->id)->first();
        $this->assertNotNull($row);
        $this->assertSame($cookie->getValue(), $row->id);
        $this->assertSame('127.0.0.1', $row->ip); // ip recorded (C §5.2)
        $this->assertNotNull($row->reauth_at);
    }

    #[Test]
    public function c_t04_idle_or_expired_session_is_logged_out_and_its_row_deleted(): void
    {
        $admin = $this->makeConfirmedAdmin();
        $cookie = $this->loginSession($admin);

        // idle beyond admin.session_idle_minutes
        DB::table('admin_sessions')->where('admin_id', $admin->id)
            ->update(['last_activity' => now()->subMinutes((int) Settings::get('admin.session_idle_minutes') + 1)]);
        $this->withCookie(AdminAuth::COOKIE, $cookie)
            ->get('/admin')->assertRedirect(route('admin.login.form'));
        $this->assertSame(0, DB::table('admin_sessions')->count());

        // lifetime beyond admin.session_max_hours
        $cookie2 = $this->loginSession($admin);
        DB::table('admin_sessions')->where('admin_id', $admin->id)
            ->update(['created_at' => now()->subHours((int) Settings::get('admin.session_max_hours') + 1)]);
        $this->withCookie(AdminAuth::COOKIE, $cookie2)
            ->get('/admin')->assertRedirect(route('admin.login.form'));
        $this->assertSame(0, DB::table('admin_sessions')->count());
    }

    #[Test]
    public function c_t06_a_disabled_admin_loses_his_session_on_first_access(): void
    {
        $admin = $this->makeConfirmedAdmin();
        $cookie = $this->loginSession($admin);
        $this->withCookie(AdminAuth::COOKIE, $cookie)->get('/admin')->assertOk();

        DB::table('admins')->where('id', $admin->id)->update(['status' => Admin::STATUS_DISABLED]);

        $this->withCookie(AdminAuth::COOKIE, $cookie)
            ->get('/admin')->assertRedirect(route('admin.login.form'));
        $this->assertSame(0, DB::table('admin_sessions')->count());
    }

    #[Test]
    public function c_t08_end_users_get_403_and_guests_are_redirected(): void
    {
        $user = User::create([
            'name' => 'کاربر عادی', 'phone' => '09123456789', 'phone_verified_at' => now(),
            'type' => 'personal', 'status' => 'active',
        ]);

        $this->get('/admin')->assertRedirect(route('admin.login.form')); // guest
        $this->actingAs($user)->get('/admin')->assertForbidden(); // end user ≠ admin

        $admin = $this->makeConfirmedAdmin();
        $cookie = $this->loginSession($admin);
        $this->withCookie(AdminAuth::COOKIE, $cookie)->get('/admin')->assertOk();
    }

    // ---- helpers ----

    private function makeConfirmedAdmin(): Admin
    {
        $admin = Admin::create([
            'name' => 'ادمین آزمون',
            'email' => 'admin-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole('owner');

        return $admin;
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
