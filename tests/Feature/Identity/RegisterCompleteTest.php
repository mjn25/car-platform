<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * B §4.2/§5/§6.B1 / B-T17 تا B-T22: تکمیل ثبت‌نام بعد از تأیید OTP —
 * نشست reg.phone_verified، ساخت اتمی user/profile/پذیرش‌ها، چک نسخه شرایط.
 * فیلدها طبق سند v2.0: name (اختیاری ۲–۸۰ فقط personal)، business_name (۳–۱۲۰)،
 * address (۱۰–۳۰۰ فقط showroom/dealership)، city_id، دو پذیرش صریح.
 */
final class RegisterCompleteTest extends TestCase
{
    use RefreshDatabase;

    private int $termsDocId;

    private int $privacyDocId;

    private string $termsSha;

    private string $privacySha;

    protected function setUp(): void
    {
        parent::setUp();

        $this->termsDocId = TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن شرایط نسخه یک')->id;
        $this->privacyDocId = TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک')->id;
        $this->termsSha = (string) DB::table('terms_documents')->where('id', $this->termsDocId)->value('body_sha256');
        $this->privacySha = (string) DB::table('terms_documents')->where('id', $this->privacyDocId)->value('body_sha256');
    }

    private function putVerifiedSession(): void
    {
        $this->withSession([
            'reg.phone_verified' => [
                'phone' => '09129999999',
                'expires_at' => now()->addMinutes(9)->getTimestamp(),
            ],
        ]);
    }

    private function personalPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'personal',
            'name' => 'کاربر آزمون',
            'accept_terms' => '1',
            'accept_privacy' => '1',
            'terms_doc_ids' => [$this->termsDocId, $this->privacyDocId],
            'terms_version_ids' => ['0.1', '0.1'],
            'terms_sha256s' => [$this->termsSha, $this->privacySha],
        ], $overrides);
    }

    private function businessPayload(array $overrides = []): array
    {
        return $this->personalPayload(array_merge([
            'type' => 'showroom',
            'business_name' => 'نمایشگاه آزمون خودرو',
            'city_id' => '12',
            'address' => 'تهران، خیابان آزمون، پلاک ۱',
        ], $overrides));
    }

    #[Test]
    public function b_t17_without_verified_phone_session_access_is_denied(): void
    {
        $this->get('/register/complete')->assertRedirect(route('login'));
        $this->post('/register/complete', $this->personalPayload())->assertRedirect(route('login'));
    }

    #[Test]
    public function b_t17_session_expires_after_ten_minutes(): void
    {
        $this->withSession([
            'reg.phone_verified' => [
                'phone' => '09129999999',
                'expires_at' => now()->subMinutes(11)->getTimestamp(),
            ],
        ]);

        $this->get('/register/complete')->assertRedirect(route('login'));
    }

    #[Test]
    public function b_t18_form_shows_doc_fields_and_pending_terms(): void
    {
        $this->putVerifiedSession();

        $response = $this->get('/register/complete');

        $response->assertOk();
        $response->assertSee('نوع حساب');
        $response->assertSee('نام کسب‌وکار');
        $response->assertSee('اعلام نوع نادرست'); // warning text of B §6.B1
        $response->assertSee('شرایط استفاده');
        $response->assertSee('سیاست حریم خصوصی');
        // hidden fields carry the exact versions the user saw (B §6.B1)
        $response->assertSee('name="terms_doc_ids[]"', false);
        $response->assertSee('name="terms_version_ids[]"', false);
        $response->assertSee('name="terms_sha256s[]"', false);
    }

    #[Test]
    public function personal_registration_creates_user_with_acceptances_and_auto_login(): void
    {
        $this->putVerifiedSession();

        $beforeSessionId = $this->app['session']->getId();
        $response = $this->post('/register/complete', $this->personalPayload());
        $afterSessionId = $this->app['session']->getId();

        $response->assertRedirect('/');

        $user = DB::table('users')->where('phone', '09129999999')->first();
        $this->assertNotNull($user);
        $this->assertSame('personal', $user->type);
        $this->assertSame('کاربر آزمون', $user->name);
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame(26, strlen((string) $user->public_id));

        // no business profile row for personal accounts
        $this->assertSame(0, DB::table('user_profiles')->count());

        // exactly one acceptance row per pending document, with the exact body hash
        $acceptances = DB::table('terms_acceptances')->where('user_id', $user->id)->orderBy('id')->get();
        $this->assertCount(2, $acceptances);
        $this->assertSame($this->termsSha, $acceptances[0]->body_sha256);
        $this->assertSame('terms', $acceptances[0]->type);
        $this->assertSame('0.1', $acceptances[0]->version);
        $this->assertSame('127.0.0.1', $acceptances[0]->ip);
        $this->assertNotNull($acceptances[0]->accepted_at);

        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'user.registered')->count());
        $this->assertSame(2, DB::table('audit_logs')->where('event_type', 'terms.accepted')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'user.login')->count());

        // registered log carries the account type only, never PII
        $meta = json_decode((string) DB::table('audit_logs')->where('event_type', 'user.registered')->value('meta'), true);
        $this->assertSame('personal', $meta['type']);
        $this->assertStringNotContainsString('09129999999', (string) DB::table('audit_logs')->where('event_type', 'user.registered')->value('meta'));

        $this->assertNotSame($beforeSessionId, $afterSessionId);
        $this->assertAuthenticated();
        $this->assertSame($user->id, (int) auth()->id());
        $response->assertSessionMissing('reg.phone_verified');

        $fresh = DB::table('users')->find($user->id);
        $this->assertNotNull($fresh->last_login_at);
    }

    #[Test]
    public function business_registration_creates_doc_profile_row(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->businessPayload());

        $user = DB::table('users')->where('phone', '09129999999')->first();
        $this->assertSame('showroom', $user->type);
        $this->assertNull($user->name); // business types ignore name (B §6.B1)

        $profile = DB::table('user_profiles')->where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertSame('نمایشگاه آزمون خودرو', $profile->business_name);
        $this->assertSame('تهران، خیابان آزمون، پلاک ۱', $profile->address);
        $this->assertSame(12, (int) $profile->city_id);
        $this->assertNull($profile->business_phone); // admin-only (module C)
    }

    #[Test]
    public function b_t19_showroom_without_business_name_or_address_is_rejected(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->businessPayload([
            'business_name' => null, 'address' => null, 'city_id' => null,
        ]))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['business_name', 'address', 'city_id']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function b_t19_personal_without_name_succeeds(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->personalPayload(['name' => null]))
            ->assertRedirect('/');

        $user = DB::table('users')->where('phone', '09129999999')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->name);
        $this->assertSame('personal', $user->type);
    }

    #[Test]
    public function broker_without_address_still_needs_business_name_and_city(): void
    {
        $this->putVerifiedSession();

        // address is required only for showroom/dealership (B §6.B1)
        $this->post('/register/complete', $this->businessPayload([
            'type' => 'broker', 'address' => null,
        ]))->assertRedirect('/');

        $profile = DB::table('user_profiles')->where('user_id', DB::table('users')->where('phone', '09129999999')->value('id'))->first();
        $this->assertNotNull($profile);
        $this->assertNull($profile->address);
        $this->assertSame('broker', DB::table('users')->where('phone', '09129999999')->value('type'));
    }

    #[Test]
    public function personal_name_length_is_two_to_eighty(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->personalPayload(['name' => 'ا']))
            ->assertSessionHasErrors(['name']);
        $this->post('/register/complete', $this->personalPayload(['name' => str_repeat('ا', 81)]))
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function business_name_length_is_three_to_one_hundred_twenty(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->businessPayload(['business_name' => 'اب']))
            ->assertSessionHasErrors(['business_name']);
        $this->post('/register/complete', $this->businessPayload(['business_name' => str_repeat('ا', 121)]))
            ->assertSessionHasErrors(['business_name']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function address_length_is_ten_to_three_hundred_for_showroom(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->businessPayload(['address' => 'کوتاه']))
            ->assertSessionHasErrors(['address']);
        $this->post('/register/complete', $this->businessPayload(['address' => str_repeat('ا', 301)]))
            ->assertSessionHasErrors(['address']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function both_consents_are_required(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->personalPayload(['accept_terms' => null]))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['accept_terms']);

        $this->post('/register/complete', $this->personalPayload(['accept_privacy' => null]))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['accept_privacy']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function legacy_office_fields_are_ignored_not_accepted(): void
    {
        $this->putVerifiedSession();

        // fields of the abandoned v1 schema must have no effect whatsoever
        $this->post('/register/complete', $this->businessPayload([
            'name_en' => 'Test Showroom',
            'postal_code' => '1234567890',
            'registered_date' => '1402-05-10',
            'registration_number' => 'R-100200',
            'national_id' => '14001234567',
            'economic_code' => 'ECO-777',
            'landline' => '02112345678',
        ]))->assertRedirect('/');

        $profile = DB::table('user_profiles')->where('user_id', DB::table('users')->where('phone', '09129999999')->value('id'))->first();
        $this->assertSame('نمایشگاه آزمون خودرو', $profile->business_name);
    }

    #[Test]
    public function b_t20_new_terms_version_between_form_and_submit_rejects_the_old_one(): void
    {
        $this->putVerifiedSession();

        // form rendered while 0.1 was current
        $this->get('/register/complete');

        // a new version is published meanwhile (what module C will do properly);
        // second-precision strings like Eloquent stores them (Laravel binds
        // Carbon without microseconds, so a .u value would never match "<= now")
        DB::table('terms_documents')->where('id', $this->termsDocId)
            ->update(['effective_at' => Carbon::now('UTC')->subMinute()->format('Y-m-d H:i:s')]);
        $now = Carbon::now('UTC')->format('Y-m-d H:i:s');
        $newTermsId = DB::table('terms_documents')->insertGetId([
            'type' => 'terms', 'version' => '0.2', 'title' => 'شرایط استفاده',
            'body' => 'متن شرایط نسخه دو', 'body_sha256' => hash('sha256', 'متن شرایط نسخه دو'),
            'status' => 'published', 'requires_reacceptance' => true,
            'published_at' => $now, 'effective_at' => $now, 'created_at' => $now,
        ]);

        // submit with the OLD hidden values → rejected, user is sent to the fresh form
        $response = $this->post('/register/complete', $this->personalPayload());

        $response->assertRedirect('/register/complete');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseMissing('terms_acceptances', ['terms_document_id' => $newTermsId]);

        // session still valid → fresh form now offers the new version
        $this->get('/register/complete')->assertOk()->assertSee('0.2');
    }

    #[Test]
    public function b_t22_failed_acceptance_insert_rolls_back_everything(): void
    {
        $this->putVerifiedSession();

        // simulate a mid-transaction failure right where the acceptance rows
        // are written: the user row is already inserted → the whole transaction
        // must roll back (no user, no profile, no acceptance, no critical log).
        // (sqlite refuses PRAGMA foreign_keys=OFF inside the RefreshDatabase
        // transaction, so the fake-row trick cannot be used here.)
        User::created(function (): void {
            throw new RuntimeException('simulated acceptance-insert failure');
        });

        $response = $this->post('/register/complete', $this->personalPayload());

        $response->assertRedirect('/register/complete');
        $response->assertSessionHas('error');

        // nothing survived: no user, no profile, no acceptance, no critical log
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_profiles', 0);
        $this->assertSame(0, DB::table('terms_acceptances')->count());
        $this->assertDatabaseMissing('audit_logs', ['event_type' => 'user.registered']);
    }

    #[Test]
    public function race_with_existing_phone_is_caught_without_partial_state(): void
    {
        $this->putVerifiedSession();

        // another registration with the same phone landed first
        DB::table('users')->insert([
            'name' => 'قبلی', 'phone' => '09129999999', 'phone_verified_at' => now(),
            'type' => 'personal', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->post('/register/complete', $this->personalPayload());

        $response->assertRedirect('/register/complete');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('user_profiles', 0);
        $this->assertDatabaseCount('terms_acceptances', 0);
    }
}
