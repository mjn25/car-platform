<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §6.B6/§7 / B-T28/B-T30: پروفایل کاربر — GET/PUT /account/profile.
 * فقط فیلدهای مجاز ویرایش می‌شوند؛ لاگ فقط نام فیلدها را دارد.
 */
final class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private int $termsDocId;

    private int $privacyDocId;

    private int $userSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->termsDocId = TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن شرایط نسخه یک')->id;
        $this->privacyDocId = TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک')->id;
    }

    private function makeUser(string $type = 'personal', array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => $type === 'personal' ? 'کاربر پروفایل' : null,
            'phone' => sprintf('091%08d', ++$this->userSeq),
            'phone_verified_at' => now(),
            'type' => $type,
            'status' => 'active',
            'city_id' => null,
            'verification_status' => 'none',
        ], $overrides));
    }

    private function acceptDocs(int $userId): void
    {
        $now = now()->format('Y-m-d H:i:s.u');
        foreach ([$this->termsDocId, $this->privacyDocId] as $docId) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $userId,
                'terms_document_id' => $docId,
                'type' => $docId === $this->termsDocId ? 'terms' : 'privacy',
                'version' => '0.1',
                'body_sha256' => (string) DB::table('terms_documents')->where('id', $docId)->value('body_sha256'),
                'ip' => '127.0.0.1',
                'user_agent' => 'test',
                'accepted_at' => $now,
            ]);
        }
    }

    private function makeAcceptedUser(string $type = 'personal', array $overrides = []): User
    {
        $user = $this->makeUser($type, $overrides);
        $this->acceptDocs((int) $user->id);

        if ($type !== 'personal') {
            DB::table('user_profiles')->insert([
                'user_id' => (int) $user->id,
                'business_name' => 'نمایشگاه اولیه',
                'address' => 'تهران، خیابان قدیمی، پلاک ۲',
                'city_id' => 12,
                'business_phone' => null,
                'updated_at' => now(),
            ]);
        }

        return $user;
    }

    private function profileMeta(User $user): array
    {
        $row = DB::table('audit_logs')->where('event_type', 'user.profile_updated')->latest('id')->first();
        $this->assertNotNull($row);

        return (array) json_decode((string) $row->meta, true);
    }

    #[Test]
    public function profile_form_renders_per_account_type(): void
    {
        $personal = $this->makeAcceptedUser();
        $business = $this->makeAcceptedUser('showroom');

        $this->actingAs($personal)->get('/account/profile')
            ->assertOk()
            ->assertSee('نام و نام خانوادگی')
            ->assertSee($personal->phone); // own full number is visible (B §7)

        $this->actingAs($business)->get('/account/profile')
            ->assertOk()
            ->assertSee('نام کسب‌وکار')
            ->assertSee('نمایشگاه اولیه');
    }

    #[Test]
    public function guests_and_users_with_pending_terms_are_diverted(): void
    {
        $this->get('/account/profile')->assertRedirect(route('login'));

        $pending = $this->makeUser(); // no acceptances yet
        $this->actingAs($pending)->get('/account/profile')->assertRedirect(route('terms.accept.form'));
    }

    #[Test]
    public function b_t28_phone_type_and_business_phone_are_ignored(): void
    {
        $user = $this->makeAcceptedUser();

        $this->actingAs($user)->put('/account/profile', [
            'name' => 'نام تازه',
            'phone' => '09129998888',
            'type' => 'broker',
            'business_phone' => '02111111111',
            'city_id' => '5',
        ])->assertRedirect(route('account.profile.form'));

        $fresh = DB::table('users')->find($user->id);
        $this->assertSame($user->phone, $fresh->phone);
        $this->assertSame('personal', $fresh->type);
        $this->assertSame(0, DB::table('user_profiles')->count()); // business_phone never written
        $this->assertSame('نام تازه', $fresh->name); // only the allowed field applied
    }

    #[Test]
    public function b_t30_log_carries_field_names_only(): void
    {
        $user = $this->makeAcceptedUser();

        $this->actingAs($user)->put('/account/profile', ['name' => 'نام بی‌نظیر'])
            ->assertRedirect(route('account.profile.form'));

        $meta = $this->profileMeta($user);
        $this->assertSame('name', $meta['fields']);
        $this->assertFalse((bool) $meta['review_needed']);
        $raw = (string) DB::table('audit_logs')->where('event_type', 'user.profile_updated')->value('meta');
        $this->assertStringNotContainsString('نام بی‌نظیر', $raw);
        $this->assertStringNotContainsString('کاربر پروفایل', $raw);
    }

    #[Test]
    public function personal_name_and_city_are_updated(): void
    {
        $user = $this->makeAcceptedUser();

        $this->actingAs($user)->put('/account/profile', ['name' => 'نام تازه', 'city_id' => '5'])
            ->assertRedirect(route('account.profile.form'));

        $fresh = DB::table('users')->find($user->id);
        $this->assertSame('نام تازه', $fresh->name);
        $this->assertSame(5, (int) $fresh->city_id);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'user.profile_updated')->count());
    }

    #[Test]
    public function business_fields_update_and_log_field_names(): void
    {
        $user = $this->makeAcceptedUser('showroom');

        $this->actingAs($user)->put('/account/profile', [
            'business_name' => 'نمایشگاه به‌روزشده',
            'address' => 'تهران، خیابان نو، پلاک ۹',
            'city_id' => '12',
        ])->assertRedirect(route('account.profile.form'));

        $profile = DB::table('user_profiles')->where('user_id', $user->id)->first();
        $this->assertSame('نمایشگاه به‌روزشده', $profile->business_name);
        $this->assertSame('تهران، خیابان نو، پلاک ۹', $profile->address);
        $this->assertNull($profile->business_phone);

        $meta = $this->profileMeta($user);
        $this->assertSame('business_name,address', $meta['fields']);
        $this->assertFalse((bool) $meta['review_needed']); // account not verified
    }

    #[Test]
    public function verified_business_change_sets_the_review_flag(): void
    {
        $user = $this->makeAcceptedUser('showroom', ['verification_status' => 'verified']);

        $this->actingAs($user)->put('/account/profile', ['business_name' => 'نمایشگاه تغییر یافته'])
            ->assertRedirect(route('account.profile.form'));

        $meta = $this->profileMeta($user);
        $this->assertTrue((bool) $meta['review_needed']); // B §6.B6 [assumption]
    }

    #[Test]
    public function invalid_values_are_rejected(): void
    {
        $personal = $this->makeAcceptedUser();
        $business = $this->makeAcceptedUser('showroom');

        $this->actingAs($personal)->put('/account/profile', ['name' => 'ا'])
            ->assertSessionHasErrors(['name']);
        $this->actingAs($business)->put('/account/profile', ['business_name' => 'اب'])
            ->assertSessionHasErrors(['business_name']);
        $this->actingAs($business)->put('/account/profile', [
            'business_name' => 'نمایشگاه اولیه', 'address' => 'کوتاه',
        ])->assertSessionHasErrors(['address']);

        $this->assertSame(0, DB::table('audit_logs')->where('event_type', 'user.profile_updated')->count());
    }

    #[Test]
    public function unchanged_submission_logs_nothing(): void
    {
        $user = $this->makeAcceptedUser();

        $this->actingAs($user)->put('/account/profile', ['name' => 'کاربر پروفایل'])
            ->assertRedirect(route('account.profile.form'));

        $this->assertSame(0, DB::table('audit_logs')->where('event_type', 'user.profile_updated')->count());
    }
}
