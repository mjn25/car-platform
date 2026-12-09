<?php

namespace Tests\Feature\Design;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * DS step 6 (the admin dashboard, §24) — the admin shell plus the
 * dashboard and the ads list restyled on the DS language while every C
 * contract (permission-filtered cards, audit labels, escaping) stays
 * intact. DS-T45..DS-T47.
 */
class AdminDesignTest extends TestCase
{
    use RefreshDatabase;

    /** DS-T45 — the admin shell carries the DS chrome and no user navbar. */
    #[Test]
    public function the_admin_shell_carries_the_ds_chrome(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $html = $this->withCookie(AdminAuth::COOKIE, $this->loginSession($owner))
            ->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="fa" dir="rtl">', $html);
        $this->assertStringContainsString('max-w-[520px] bg-cream text-ink', $html); // the shared container
        $this->assertStringContainsString('id="toasts"', $html); // §25 toast mount
        $this->assertStringContainsString('rounded-2xl border border-ink bg-paper p-3 text-center shadow-card', $html); // §24 stat card
        $this->assertStringContainsString('text-[20px] font-bold tnum', $html); // the 20px number
        $this->assertStringContainsString(__('admin.home.cards.registrations'), $html);
        $this->assertStringContainsString(__('admin.home.cards.health'), $html);
        $this->assertStringContainsString(__('admin.home.cards.security'), $html);
        $this->assertStringContainsString(__('admin.menu.account'), $html);
    }

    /** DS-T46 — C-T32 still holds: the observer sees only its card. */
    #[Test]
    public function the_permission_filtering_survives_the_restyle(): void
    {
        $observer = $this->makeAdminWithRole('observer');
        $html = $this->withCookie(AdminAuth::COOKIE, $this->loginSession($observer))
            ->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString(__('admin.home.cards.registrations'), $html);
        $this->assertStringNotContainsString(__('admin.home.cards.health'), $html);
        $this->assertStringNotContainsString(__('admin.home.cards.security'), $html);
        Cache::forget('admin.home.cards.v1');
    }

    /** DS-T47 — the ads list is rows now, filters and the empty state kept. */
    #[Test]
    public function the_ads_list_renders_ds_rows(): void
    {
        $owner = $this->makeAdminWithRole('owner');
        $html = $this->withCookie(AdminAuth::COOKIE, $this->loginSession($owner))
            ->get('/admin/ads')->assertOk()->getContent();

        $this->assertStringContainsString('name="status"', $html); // the query filter
        $this->assertStringContainsString('name="search"', $html);
        $this->assertStringContainsString(__('admin.ads.list_empty'), $html); // the empty state
        $this->assertStringContainsString('rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card', $html); // the §21 filter card
        $this->assertStringContainsString(__('admin.menu.ads'), $html);
    }

    /** DS-T47b/T48 — DoD #5: EVERY admin view carries NO raw Persian. */
    #[Test]
    public function the_admin_views_carry_no_persian_outside_lang(): void
    {
        $base = dirname(__DIR__, 3).'/resources/views';
        $views = [
            $base.'/layouts/admin.blade.php',
            ...glob($base.'/admin/*.blade.php'),
            ...glob($base.'/admin/*/*.blade.php'),
        ];
        $this->assertGreaterThan(15, count($views), 'the admin views must all be scanned');
        foreach ($views as $path) {
            $rel = str_replace(dirname(__DIR__, 3).'/', '', $path);
            $code = (string) preg_replace('/{{--.*?--}}/s', '', (string) file_get_contents($path));
            preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $code, $m);
            $this->assertSame([], $m, "raw Persian outside lang: $rel");
        }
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
