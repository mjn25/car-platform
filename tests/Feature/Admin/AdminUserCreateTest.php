<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * US-ADM-02 (users.create): an admin opens an account for someone who
 * cannot run the OTP flow. The write rides Identity's AdminUserCreation —
 * ONE transaction (user + business profile), the phone is born VERIFIED
 * and ACTIVE, uniqueness covers soft-deleted rows (the reserved phone can
 * never be reissued), the audit row is CRITICAL, and the permission gates
 * every route: no users.create, no creation.
 */
final class AdminUserCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک');
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک');
        DB::table('cities')->insert(['id' => 1, 'province_id' => 1, 'name_fa' => 'تهران', 'slug' => 'tehran', 'is_active' => true]);
    }

    #[Test]
    public function the_owner_creates_a_personal_account(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);

        $cookie->get('/admin/users/create')->assertOk()->assertSee(__('admin.users.create.title'), false);

        $cookie->post('/admin/users/create', [
            'phone' => '09121112233',
            'type' => 'personal',
            'name' => 'کاربر دستی',
        ])->assertRedirect()
            ->assertSessionHas('status', __('admin.users.create.created'));

        $user = User::query()->where('phone', '09121112233')->first();
        $this->assertNotNull($user);
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->phone_verified_at); // the admin vouches for the number
        $this->assertSame('کاربر دستی', $user->name);
        $this->assertDatabaseMissing('user_profiles', ['user_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'user.created_by_admin',
            'actor_type' => 'admin',
            'actor_id' => $admin->id,
        ]);
    }

    #[Test]
    public function a_business_account_carries_its_profile(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);

        $cookie->post('/admin/users/create', [
            'phone' => '09124445566',
            'type' => 'showroom',
            'business_name' => 'نمایشگاه آزمون',
            'address' => 'تهران، خیابان آزمون، پلاک ۱۲',
            'city_id' => 1,
        ])->assertRedirect();

        $user = User::query()->where('phone', '09124445566')->first();
        $this->assertNotNull($user);
        $this->assertSame('showroom', $user->type);
        $this->assertDatabaseHas('user_profiles', [
            'user_id' => $user->id,
            'business_name' => 'نمایشگاه آزمون',
            'city_id' => 1,
        ]);
    }

    #[Test]
    public function a_duplicate_phone_is_refused_even_across_soft_deletes(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);
        $user = $this->makeUser('09127778899');
        $user->delete(); // soft delete keeps the phone reserved (B §6.B1)

        $cookie->post('/admin/users/create', ['phone' => '09127778899', 'type' => 'personal'])
            ->assertRedirect()
            ->assertSessionHas('error', __('identity.admin_create.phone_taken'));

        $this->assertSame(1, User::withTrashed()->where('phone', '09127778899')->count());
    }

    #[Test]
    public function business_rules_hold_showroom_needs_name_city_and_address(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);

        // no business name / no city / no address
        $cookie->post('/admin/users/create', ['phone' => '09129990001', 'type' => 'showroom'])
            ->assertRedirect()
            ->assertSessionHas('error', __('identity.admin_create.business_name_required'));

        $cookie->post('/admin/users/create', [
            'phone' => '09129990002', 'type' => 'showroom', 'business_name' => 'نمایشگاه آزمون',
        ])->assertRedirect()
            ->assertSessionHas('error', __('identity.admin_create.city_required'));

        $cookie->post('/admin/users/create', [
            'phone' => '09129990003', 'type' => 'showroom', 'business_name' => 'نمایشگاه آزمون', 'city_id' => 1,
        ])->assertRedirect()
            ->assertSessionHas('error', __('identity.admin_create.address_required'));

        $this->assertSame(0, User::query()->where('type', 'showroom')->count());
    }

    #[Test]
    public function an_invalid_phone_is_refused(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);

        $cookie->post('/admin/users/create', ['phone' => '12345', 'type' => 'personal'])
            ->assertRedirect()
            ->assertSessionHas('error', __('identity.admin_create.invalid_phone'));

        $this->assertSame(0, User::query()->count());
    }

    #[Test]
    public function a_role_without_users_create_is_403(): void
    {
        foreach (['ad_manager', 'blogger', 'observer'] as $role) {
            $admin = $this->makeAdminWithRole($role);
            $cookie = $this->sessionCookie($admin);
            $cookie->get('/admin/users/create')->assertForbidden();
            $cookie->post('/admin/users/create', ['phone' => '09121110000', 'type' => 'personal'])->assertForbidden();
        }
    }

    private function makeUser(string $phone): User
    {
        return User::create([
            'name' => 'کاربر آزمون',
            'phone' => $phone,
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => 'active',
        ])->fresh();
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

    private function sessionCookie(Admin $admin): TestResponse|static
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        $done = $this->post('/admin/two-factor/challenge', ['code' => $code])
            ->assertRedirect(route('admin.home'));
        $cookie = (string) ($done->getCookie(AdminAuth::COOKIE)?->getValue() ?? '');
        $this->assertNotSame('', $cookie);

        return $this->withCookie(AdminAuth::COOKIE, $cookie);
    }
}
