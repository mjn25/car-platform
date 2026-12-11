<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\ChainStatus;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.14 (C11) — US-C-13: audit log viewer (owner only). Filters, the
 * chain-status banner from the last audit:verify, and the READ-ONLY rule:
 * no edit/delete route exists; PUT/DELETE answer 405 (C-T27).
 */
final class AdminAuditTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function non_owner_roles_cannot_open_the_audit_page(): void
    {
        $adManager = $this->makeAdminWithRole('ad_manager');
        $support = $this->makeAdminWithRole('support');
        $observer = $this->makeAdminWithRole('observer');

        foreach ([$adManager, $support, $observer] as $admin) {
            $sid = $this->loginSession($admin);
            $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin/audit')->assertForbidden();
        }
    }

    #[Test]
    public function c_t27_owner_sees_rows_and_the_page_has_no_write_route(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        AuditLogger::record('user.login', Actor::user(7), Subject::make('user', 7), [], false);
        AuditLogger::record('admin.login', Actor::admin(1), Subject::make('admin', 1), ['new_device' => 'false'], false);

        $cookie->get('/admin/audit')
            ->assertOk()
            ->assertSee('user.login')
            ->assertSee('admin.login')
            ->assertSee(__('admin.audit.chain_never_run'));

        // PUT / POST / DELETE on the same URI → 405 (read-only, C-T27)
        $cookie->put('/admin/audit')->assertStatus(405);
        $cookie->delete('/admin/audit')->assertStatus(405);
        $cookie->post('/admin/audit')->assertStatus(405);
    }

    #[Test]
    public function c_t27_filters_narrow_the_result(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        AuditLogger::record('user.login', Actor::user(7), Subject::make('user', 7), [], false);
        AuditLogger::record('admin.login', Actor::admin(1), Subject::make('admin', 1), ['new_device' => 'false'], false);

        // filtering by event hides the other row (its meta is unique).
        // NOTE: query params go in the URI — the second get() arg is HEADERS.
        $cookie->get('/admin/audit?event=user.login')
            ->assertOk()
            ->assertSee('مجموع ردیف‌ها: 1')
            ->assertDontSee('new_device');

        // actor filter — note: the login flow itself writes an admin.login row,
        // so filter on the test user's actor instead of the owner's id
        $cookie->get('/admin/audit?actor_type=user&actor_id=7')
            ->assertOk()
            ->assertSee('مجموع ردیف‌ها: 1')
            ->assertDontSee('new_device');

        // a non-numeric subject id is ignored, not injected
        $cookie->get('/admin/audit?subject_id=7+OR+1%3D1')->assertOk();
    }

    #[Test]
    public function the_chain_banner_follows_the_last_audit_verify_result(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        AuditLogger::record('user.login', Actor::user(7), Subject::make('user', 7), [], false);

        Artisan::call('audit:verify');
        $this->assertSame('ok', ChainStatus::last()['status']);
        $cookie->get('/admin/audit')->assertOk()->assertSee(__('admin.audit.chain_ok', ['time' => ChainStatus::last()['checked_at']]));

        // simulate tampering OUTSIDE the application, then verify again.
        // the FIRST row id is not hardcoded: MariaDB keeps the AUTO_INCREMENT
        // counter across rolled-back tests (sqlite resets it, MySQL does not)
        $firstId = (int) DB::table('audit_logs')->min('id');
        DB::table('audit_logs')->where('id', $firstId)->update(['row_hash' => str_repeat('f', 64)]);
        $exit = Artisan::call('audit:verify');
        $this->assertSame(1, $exit);
        $status = ChainStatus::last();
        $this->assertSame('broken', $status['status']);
        $this->assertSame($firstId, $status['first_bad_id']);

        $cookie->get('/admin/audit')->assertOk()->assertSee(__('admin.audit.chain_broken', ['id' => $firstId]));
    }

    #[Test]
    public function rows_are_paginated_25_per_page(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        for ($i = 0; $i < 30; $i++) {
            AuditLogger::record('user.login', Actor::user($i + 1), null, [], false);
        }

        $cookie->get('/admin/audit')->assertOk()
            ->assertSee('صفحه 1 از 2')
            ->assertSee('user #30'); // newest row is on page 1 (desc order)
        $cookie->get('/admin/audit?page=2')->assertOk()
            ->assertSee('صفحه 2 از 2')
            ->assertSee('user #5') // oldest rows are on page 2
            ->assertDontSee('user #30');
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
}
