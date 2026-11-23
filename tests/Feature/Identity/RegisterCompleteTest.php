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
            'name' => 'کاربر آزمون',
            'type' => 'personal',
            'city_id' => null,
            'info_commitment' => '1',
            'accept_terms' => '1',
            'terms_doc_ids' => [$this->termsDocId, $this->privacyDocId],
            'terms_version_ids' => ['0.1', '0.1'],
            'terms_sha256s' => [$this->termsSha, $this->privacySha],
        ], $overrides);
    }

    private function businessPayload(): array
    {
        return $this->personalPayload([
            'type' => 'showroom',
            'name' => 'نمایشگاه آزمون',
            'name_en' => 'Test Showroom',
            'city_id' => '12',
            'address' => 'تهران، خیابان آزمون، پلاک ۱',
            'postal_code' => '1234567890',
            'registered_date' => '1402-05-10',
            'registration_number' => 'R-100200',
            'national_id' => '14001234567',
            'economic_code' => 'ECO-777',
            'landline' => '02112345678',
        ]);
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
    public function b_t18_form_shows_profile_fields_and_pending_terms(): void
    {
        $this->putVerifiedSession();

        $response = $this->get('/register/complete');

        $response->assertOk();
        $response->assertSee('نام و نام خانوادگی');
        $response->assertSee('نوع حساب');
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
    public function business_registration_creates_profile_row(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->businessPayload());

        $user = DB::table('users')->where('phone', '09129999999')->first();
        $this->assertSame('showroom', $user->type);

        $profile = DB::table('user_profiles')->where('user_id', $user->id)->first();
        $this->assertNotNull($profile);
        $this->assertSame('Test Showroom', $profile->name_en);
        $this->assertSame('R-100200', $profile->registration_number);
        $this->assertSame('14001234567', $profile->national_id);
    }

    #[Test]
    public function business_type_without_business_fields_is_rejected(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->personalPayload(['type' => 'dealership']))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['name_en', 'address']);

        $this->assertSame(0, DB::table('users')->where('phone', '09129999999')->count());
    }

    #[Test]
    public function missing_name_or_commitment_is_rejected(): void
    {
        $this->putVerifiedSession();

        $this->post('/register/complete', $this->personalPayload(['name' => '']))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['name']);

        $this->post('/register/complete', $this->personalPayload(['info_commitment' => null]))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['info_commitment']);

        $this->post('/register/complete', $this->personalPayload(['accept_terms' => null]))
            ->assertRedirect('/register/complete')
            ->assertSessionHasErrors(['accept_terms']);

        $this->assertDatabaseCount('users', 0);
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
