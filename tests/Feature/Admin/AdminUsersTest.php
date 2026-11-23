<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * C §10.3 (C5) — US-C-09: user list and user file. Masked phones by default,
 * full reveal with users.view_phone + admin.viewed_user audit, full-phone
 * search is logged, the file shows profile/acceptances/sessions and the
 * timeline hides IP/UA while logging admin.viewed_user_timeline. Internal
 * notes (notes.write) are logged and NEVER shown to the end user (C-T17).
 */
final class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک');
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک');
    }

    #[Test]
    public function the_users_view_matrix_gates_list_and_file(): void
    {
        $user = $this->makeUser();

        foreach (['owner', 'support', 'observer'] as $role) {
            $admin = $this->makeAdminWithRole($role);
            $sid = $this->loginSession($admin);
            $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);
            $cookie->get('/admin/users')->assertOk();
            $cookie->get('/admin/users/'.$user->public_id)->assertOk();
        }

        // ad_manager has NO users.view (C §7.2)
        $adManager = $this->makeAdminWithRole('ad_manager');
        $sid = $this->loginSession($adManager);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);
        $cookie->get('/admin/users')->assertForbidden();
        $cookie->get('/admin/users/'.$user->public_id)->assertForbidden();
    }

    #[Test]
    public function c_t17_lists_mask_the_phone_and_reveal_needs_permission_and_logs(): void
    {
        $user = $this->makeUser(['phone' => '09120000001']);

        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        // masked in the list, never the full number
        $cookie->get('/admin/users')->assertOk()
            ->assertSee('0912***0001')
            ->assertDontSee('09120000001');

        // reveal with users.view_phone → full number + critical audit
        $cookie->post('/admin/users/'.$user->public_id.'/phone-reveal')
            ->assertOk()
            ->assertSee('09120000001');
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.viewed_user',
            'actor_type' => 'admin',
            'actor_id' => $support->id,
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);

        // observer HAS users.view but NO users.view_phone → 403
        $observer = $this->makeAdminWithRole('observer');
        $sidO = $this->loginSession($observer);
        $this->withCookie(AdminAuth::COOKIE, $sidO)
            ->post('/admin/users/'.$user->public_id.'/phone-reveal')
            ->assertForbidden();
    }

    #[Test]
    public function full_phone_search_is_logged_and_last4_search_is_not(): void
    {
        $this->makeUser(['phone' => '09120000001', 'name' => 'کاربر یک']);
        $this->makeUser(['phone' => '09120000011', 'name' => 'کاربر دو']);

        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        // full phone → match + audit log
        $cookie->get('/admin/users?search=09120000001')->assertOk()
            ->assertSee('0912***0001');
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'admin.viewed_user')->count());

        // last 4 digits → matches without logging a reveal
        $cookie->get('/admin/users?search=0011')->assertOk()
            ->assertSee('0912***0011');
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'admin.viewed_user')->count());
    }

    #[Test]
    public function file_page_shows_profile_acceptances_sessions_and_no_technical_ip(): void
    {
        $user = $this->makeUser(['type' => 'showroom']);
        DB::table('user_profiles')->insert([
            'user_id' => $user->id,
            'business_name' => 'نمایشگاه آزمون',
            'address' => 'تهران، خیابان آزمون، پلاک ۱',
            'city_id' => null,
            'updated_at' => now('UTC'),
        ]);
        foreach (DB::table('terms_documents')->whereIn('type', ['terms', 'privacy'])->get() as $doc) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id,
                'terms_document_id' => $doc->id,
                'type' => $doc->type,
                'version' => $doc->version,
                'body_sha256' => $doc->body_sha256,
                'ip' => '198.51.100.7',
                'accepted_at' => now('UTC'),
            ]);
        }
        DB::table('sessions')->insert([
            'id' => 'sess-user-0000000000000001',
            'user_id' => $user->id,
            'ip_address' => '198.51.100.7',
            'user_agent' => 'TestUA',
            'payload' => base64_encode('x'),
            'last_activity' => time(),
        ]);

        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);

        $this->withCookie(AdminAuth::COOKIE, $sid)
            ->get('/admin/users/'.$user->public_id)
            ->assertOk()
            ->assertSee('نمایشگاه آزمون')
            ->assertSee('0.1') // acceptance version
            ->assertDontSee('198.51.100.7'); // §11: no technical IP by default
    }

    #[Test]
    public function c_t17_timeline_needs_permission_logs_the_view_and_hides_ip_ua(): void
    {
        $user = $this->makeUser();
        AuditLogger::record('user.login', Actor::user((int) $user->id), Subject::make('user', (int) $user->id), [], false);

        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->get('/admin/users/'.$user->public_id.'/timeline')
            ->assertOk()
            ->assertSee('user.login')
            ->assertDontSee('127.0.0.1')
            ->assertDontSee('Symfony');

        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.viewed_user_timeline',
            'actor_type' => 'admin',
            'actor_id' => $support->id,
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);

        // ad_manager lacks users.view_timeline → direct URL is 403
        $adManager = $this->makeAdminWithRole('ad_manager');
        $sidA = $this->loginSession($adManager);
        $this->withCookie(AdminAuth::COOKIE, $sidA)
            ->get('/admin/users/'.$user->public_id.'/timeline')
            ->assertForbidden();
    }

    #[Test]
    public function internal_notes_are_logged_and_never_reach_the_end_user(): void
    {
        $user = $this->makeUser();
        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $body = 'یادداشت داخلی آزمون — فقط برای ادمین‌ها';
        $cookie->post('/admin/users/'.$user->public_id.'/notes', ['body' => $body])
            ->assertRedirect(route('admin.users.file', $user->public_id));

        $this->assertDatabaseHas('admin_notes', [
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'admin.note_added',
            'actor_type' => 'admin',
            'actor_id' => $support->id,
        ]);

        // visible for admins...
        $cookie->get('/admin/users/'.$user->public_id)->assertOk()->assertSee($body);

        // ...but NEVER for the user themselves (accept terms first, then open
        // the profile page — the note text must not appear anywhere in it)
        foreach (DB::table('terms_documents')->whereIn('type', ['terms', 'privacy'])->get() as $doc) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id,
                'terms_document_id' => $doc->id,
                'type' => $doc->type,
                'version' => $doc->version,
                'body_sha256' => $doc->body_sha256,
                'accepted_at' => now('UTC'),
            ]);
        }

        $this->actingAs($user)->get('/account/profile')
            ->assertOk()
            ->assertDontSee('فقط برای ادمین‌ها');
    }

    #[Test]
    public function the_user_list_is_paginated_25_per_page(): void
    {
        for ($i = 1; $i <= 26; $i++) {
            $this->makeUser(['phone' => sprintf('0912000%04d', $i)]);
        }

        $support = $this->makeAdminWithRole('support');
        $sid = $this->loginSession($support);
        $cookie = $this->withCookie(AdminAuth::COOKIE, $sid);

        $cookie->get('/admin/users')->assertOk()->assertSee('صفحه 1 از 2');
        $cookie->get('/admin/users?page=2')->assertOk()->assertSee('صفحه 2 از 2');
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
