<?php

namespace Tests\Feature\Admin;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * US-ADM-01 (ads.create_for_user): the admin opens an ad ON BEHALF of a
 * user. The write rides AdAdminCreation (the C-T23 seam — admin code never
 * touches the Ads models), the machine audits the DRAFT under the admin
 * actor plus the ad.created_by_admin row, the §9.1 pipeline handles the
 * admin's pictures, and the submit intent runs the EXACT owner pipeline
 * (limits, FULL validation, moderation). The permission gates everything:
 * a role without ads.create_for_user is 403.
 */
final class AdminAdCreateTest extends TestCase
{
    use RefreshDatabase;

    private int $brandId;

    private int $modelId;

    private int $cityId = 1;

    private int $colorId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->brandId = (int) DB::table('brands')->insertGetId([
            'name_fa' => 'پژو', 'name_en' => 'Peugeot', 'slug' => 'peugeot', 'is_active' => true,
        ]);
        $this->modelId = (int) DB::table('car_models')->insertGetId([
            'brand_id' => $this->brandId, 'name_fa' => '۲۰۶', 'slug' => '206', 'is_active' => true,
        ]);
        DB::table('cities')->insert(['id' => $this->cityId, 'province_id' => 1, 'name_fa' => 'تهران', 'slug' => 'tehran', 'is_active' => true]);
        DB::table('colors')->insert(['id' => $this->colorId, 'name_fa' => 'سفید', 'is_active' => true]);
        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک');
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک');
        $this->setSetting('ads.min_images', 0);
    }

    #[Test]
    public function the_picker_finds_the_owner_and_the_form_renders(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);
        $user = $this->makeUser();

        $cookie->get('/admin/ads/create')->assertOk()->assertSee(__('admin.ads.create.step_phone'), false);

        $cookie->get(route('admin.ads.create', ['phone' => $user->phone]))
            ->assertOk()
            ->assertSee(__('admin.ads.create.step_fields'), false);
    }

    #[Test]
    public function an_unknown_phone_shows_the_honest_error(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);

        $cookie->get(route('admin.ads.create', ['phone' => '09120000000']))
            ->assertOk()
            ->assertSee(__('admin.ads.create.owner_missing'), false);
    }

    #[Test]
    public function the_owner_role_creates_a_draft_for_the_user(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);
        $user = $this->makeUser();

        $payload = $this->adPayload($user->id, 'draft');

        $cookie->post('/admin/ads/create', $payload)
            ->assertRedirect()
            ->assertSessionHas('status', __('admin.ads.create.drafted'));

        $ad = Ad::query()->latest('id')->first();
        $this->assertNotNull($ad);
        $this->assertSame(Ad::STATUS_DRAFT, $ad->status);
        $this->assertSame($user->id, (int) $ad->user_id);
        $this->assertSame($user->phone, $ad->contact_phone); // the OWNER's snapshot
        $this->assertSame(1404, (int) $ad->year);

        // the machine history carries the ADMIN actor, plus the attribution row
        $this->assertDatabaseHas('ad_status_history', ['ad_id' => $ad->id, 'actor_type' => 'admin', 'actor_id' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.created_by_admin', 'actor_type' => 'admin', 'actor_id' => $admin->id]);
    }

    #[Test]
    public function the_submit_intent_runs_the_full_pipeline(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);
        $user = $this->makeUser();

        $cookie->post('/admin/ads/create', $this->adPayload($user->id, 'submit'))
            ->assertRedirect()
            ->assertSessionHas('status', __('admin.ads.create.submitted'));

        $ad = Ad::query()->latest('id')->first();
        $this->assertNotNull($ad);
        // E-T15: a submit NEVER lands active — pending_review, the moderation decides
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->status);
        $this->assertSame($user->id, (int) $ad->user_id);
        $this->assertDatabaseHas('audit_logs', ['event_type' => 'ad.created_by_admin']);
    }

    #[Test]
    public function uploaded_pictures_ride_the_hardened_pipeline(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);
        $user = $this->makeUser();

        $payload = $this->adPayload($user->id, 'draft');
        $payload['images'] = [
            UploadedFile::fake()->image('a.jpg', 900, 700),
            UploadedFile::fake()->image('b.jpg', 900, 700),
        ];

        $cookie->post('/admin/ads/create', $payload)->assertRedirect();

        $ad = Ad::query()->latest('id')->first();
        $this->assertNotNull($ad);
        $this->assertSame(2, DB::table('ad_images')->where('ad_id', $ad->id)->whereNull('deleted_at')->count());
        // the stored bytes are a full re-encode: the upload bytes never survive (E §9.1)
        $row = DB::table('ad_images')->where('ad_id', $ad->id)->orderBy('position')->first();
        $this->assertMatchesRegularExpression('/^ads\/\d{2}\/\d{2}\/[0-9a-f]{40}\.(jpg|webp)$/', (string) $row->path_original);
    }

    #[Test]
    public function a_role_without_ads_create_for_user_is_403(): void
    {
        foreach (['blogger', 'observer'] as $role) {
            $admin = $this->makeAdminWithRole($role);
            $cookie = $this->sessionCookie($admin);
            $cookie->get('/admin/ads/create')->assertForbidden();
            $cookie->post('/admin/ads/create', $this->adPayload($this->makeUser()->id, 'draft'))->assertForbidden();
        }
    }

    #[Test]
    public function a_suspended_owner_is_refused_with_the_honest_message(): void
    {
        $admin = $this->makeAdminWithRole('owner');
        $cookie = $this->sessionCookie($admin);
        $user = $this->makeUser('suspended');

        $cookie->post('/admin/ads/create', $this->adPayload($user->id, 'draft'))
            ->assertRedirect()
            ->assertSessionHas('error', __('ads.errors.user_not_active'));

        $this->assertSame(0, DB::table('ads')->where('user_id', $user->id)->count());
    }

    private function setSetting(string $key, mixed $value): void
    {
        // the documented write path (A §4.6) — also clears the cache
        Settings::set($key, $value, null, 'تنظیم مقدار آزمایشی برای این تست');
    }

    private function adPayload(int $userId, string $intent): array
    {
        return [
            'user_id' => $userId,
            'brand_id' => $this->brandId,
            'model_id' => $this->modelId,
            'trim_id' => null,
            'year' => 1404,
            'year_calendar' => 'jalali',
            'condition' => 'used',
            'city_id' => $this->cityId,
            'mileage' => 50000,
            'color_id' => $this->colorId,
            'fuel_type' => 'petrol',
            'gearbox' => 'manual',
            'body_condition' => 'unpainted',
            'sale_type' => 'cash',
            'price_type' => 'fixed',
            'price' => 450000000,
            'description' => 'خودروی تمیز بدون رنگ، بیمه کامل، لاستیک‌ها نو.',
            'intent' => $intent,
        ];
    }

    private function makeUser(string $status = 'active'): User
    {
        return User::create([
            'name' => 'کاربر آزمون',
            'phone' => '0912'.sprintf('%07d', random_int(0, 9999999)),
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => $status,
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
