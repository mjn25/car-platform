<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.0 (C0) — US-C-06: panel home with permission-filtered cards. Card
 * data comes from module AdminQuerys behind a 60-second cache; each role
 * sees ONLY its own cards (C-T32). Cards of modules that do not exist yet
 * (ads review queue, comments, blog, reports) arrive with their slices.
 */
final class AdminHomeCardsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function c_t32_every_role_sees_only_its_permitted_cards(): void
    {
        // observer: stats.view yes, audit.view no, admins.manage no
        $observer = $this->makeAdminWithRole('observer');
        $sidO = $this->loginSession($observer);
        $this->withCookie(AdminAuth::COOKIE, $sidO)->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.home.cards.registrations'))
            ->assertDontSee(__('admin.home.cards.health'))
            ->assertDontSee(__('admin.home.cards.security'));

        // support: stats.view yes, audit.view no, admins.manage no
        $support = $this->makeAdminWithRole('support');
        $sidS = $this->loginSession($support);
        $this->withCookie(AdminAuth::COOKIE, $sidS)->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.home.cards.registrations'))
            ->assertDontSee(__('admin.home.cards.security'));

        // owner: every card
        $owner = $this->makeAdminWithRole('owner');
        $sidW = $this->loginSession($owner);
        $this->withCookie(AdminAuth::COOKIE, $sidW)->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.home.cards.registrations'))
            ->assertSee(__('admin.home.cards.health'))
            ->assertSee(__('admin.home.cards.security'));
    }

    #[Test]
    public function card_data_is_cached_for_60_seconds(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);

        $this->withCookie(AdminAuth::COOKIE, $sid)->get('/admin')->assertOk();
        $this->assertTrue(Cache::has('admin.home.cards.v1'));
    }

    #[Test]
    public function health_card_shows_the_chain_status(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        Cache::forget('admin.home.cards.v1');
        $cookie->get('/admin')->assertOk()->assertSee(__('admin.home.chain_unknown'));

        Artisan::call('audit:verify');
        Cache::forget('admin.home.cards.v1');
        $cookie->get('/admin')->assertOk()->assertSee(__('admin.home.chain_ok_short'));
    }

    #[Test]
    public function security_card_counts_recent_failed_logins(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $sid = $this->loginSession($owner);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        AuditLogger::record('admin.login_failed', Actor::guest(), Subject::make('admin', 1), ['reason' => 'abc123def456'], false);
        Cache::forget('admin.home.cards.v1');

        $cookie->get('/admin')->assertOk()->assertSee(__('admin.home.security_alert'));
    }

    #[Test]
    public function menu_skeleton_is_permission_gated(): void
    {
        $observer = $this->makeAdminWithRole('observer');
        $sidO = $this->loginSession($observer);
        // observer has users.view (menu link) but NOT admins.manage
        $this->withCookie(AdminAuth::COOKIE, $sidO)->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.menu.users'))
            ->assertDontSee(__('admin.menu.admins'));

        $owner = $this->makeAdminWithRole('owner');
        $sidW = $this->loginSession($owner);
        $this->withCookie(AdminAuth::COOKIE, $sidW)->get('/admin')
            ->assertOk()
            ->assertSee(__('admin.menu.admins'))
            ->assertSee(__('admin.menu.settings'))
            ->assertSee(__('admin.menu.audit'));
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
