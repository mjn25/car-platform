<?php

namespace Tests\Feature\Identity;

use App\Modules\Identity\Support\Sms\SmsDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeSmsDriver;
use Tests\TestCase;

/**
 * B §۵/§۶.B1 / B-T08، B-T15، B-T16، B-T23، B-T24، B-T25: جریان HTTP ارسال و
 * تأیید OTP — نشست otp.phone، شاخه‌های وضعیت کاربر پس از تأیید.
 * فرم تکمیل ثبت‌نام (POST /register/complete) استوری بعدی است.
 */
final class AuthOtpFlowTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsDriver $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new FakeSmsDriver;
        $this->app->bind(SmsDriver::class, fn () => $this->sms);
    }

    private function insertUser(string $phone, string $status = 'active', bool $softDelete = false): int
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'کاربر جریان',
            'phone' => $phone,
            'phone_verified_at' => Carbon::now('UTC')->format('Y-m-d H:i:s.u'),
            'type' => 'personal',
            'status' => $status,
            'status_reason' => $status === 'active' ? null : 'نقض قواعد آگهی',
            'created_at' => now(),
            'updated_at' => now(),
            'password' => null,
            'email' => null,
        ]);

        if ($softDelete) {
            DB::table('users')->where('id', $id)->update(['deleted_at' => now()]);
        }

        return $id;
    }

    #[Test]
    public function b_t08_response_is_identical_for_existing_and_new_phone(): void
    {
        $this->insertUser('09123456789');

        $existing = $this->post('/auth/otp/send', ['phone' => '09123456789']);
        $new = $this->post('/auth/otp/send', ['phone' => '09129999999']);

        $this->assertSame($existing->status(), $new->status());
        $this->assertSame($existing->headers->get('Location'), $new->headers->get('Location'));

        $this->assertSame(2, DB::table('otp_codes')->count());
        $this->assertSame(2, DB::table('audit_logs')->where('event_type', 'otp.sent')->count());
    }

    #[Test]
    public function invalid_phone_returns_field_error_without_otp_row(): void
    {
        $response = $this->post('/auth/otp/send', ['phone' => '0912345']);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('otp_codes', 0);
    }

    #[Test]
    public function send_puts_phone_in_session_and_redirects_to_verify_form(): void
    {
        $response = $this->post('/auth/otp/send', ['phone' => '۰۹۱۲۳۴۵۶۷۸۹']);

        $response->assertRedirect(route('auth.otp.verify.form'));
        $session = $response->assertSessionHas('otp.phone')->getSession();
        $this->assertSame('09123456789', $session->get('otp.phone')['phone']);

        // فرم تأیید شماره ماسک‌شده را نشان می‌دهد، نه شماره کامل
        $this->get(route('auth.otp.verify.form'))
            ->assertOk()
            ->assertSee('0912***6789')
            ->assertDontSee('09123456789');
    }

    #[Test]
    public function b_t15_verify_without_session_phone_redirects_to_login(): void
    {
        $this->get(route('auth.otp.verify.form'))->assertRedirect(route('login'));
        $this->post(route('auth.otp.verify'), ['code' => '123456'])->assertRedirect(route('login'));
    }

    #[Test]
    public function b_t16_session_phone_expires_after_ten_minutes(): void
    {
        $this->post('/auth/otp/send', ['phone' => '09123456789']);

        Carbon::setTestNow(Carbon::now('UTC')->addMinutes(11));

        $this->get(route('auth.otp.verify.form'))->assertRedirect(route('login'));

        Carbon::setTestNow(); // پاک‌سازی
    }

    #[Test]
    public function correct_code_for_new_phone_sets_registration_session(): void
    {
        $this->post('/auth/otp/send', ['phone' => '09129999999']);
        $code = $this->sms->lastCode();

        $response = $this->post(route('auth.otp.verify'), ['code' => $code]);

        // BUG-02 regression: the verified new phone lands DIRECTLY on the
        // registration form — never back on the phone-entry loop
        $response->assertRedirect(route('register.complete.form'));
        $response->assertSessionHas('reg.phone_verified');
        $response->assertSessionMissing('otp.phone');
        $this->assertGuest();

        $response->assertSessionHas('status', __('identity.flow.phone_verified'));

        // کاربر هنوز ساخته نشده است (استوری بعدی)
        $this->assertDatabaseMissing('users', ['phone' => '09129999999']);
    }

    #[Test]
    public function bug_02_new_phone_loop_reaches_the_registration_form_end_to_end(): void
    {
        // the owner-reported loop: send → verify → the NEXT page must be the
        // registration form (status 200), not the phone entry again
        $this->post('/auth/otp/send', ['phone' => '09128888888']);
        $this->post(route('auth.otp.verify'), ['code' => $this->sms->lastCode()])
            ->assertRedirect(route('register.complete.form'));

        $this->get(route('register.complete.form'))
            ->assertOk()
            ->assertSee(__('identity.auth.register_heading'), false);
    }

    #[Test]
    public function b_t25_correct_code_logs_active_user_in_with_regenerated_session(): void
    {
        $userId = $this->insertUser('09123456789');

        $this->post('/auth/otp/send', ['phone' => '09123456789']);
        $code = $this->sms->lastCode();

        $beforeSessionId = $this->app['session']->getId();
        $this->post(route('auth.otp.verify'), ['code' => $code]);
        $afterSessionId = $this->app['session']->getId();

        $this->assertNotSame($beforeSessionId, $afterSessionId);
        $this->assertAuthenticated();
        $this->assertSame($userId, (int) auth()->id());

        $user = DB::table('users')->find($userId);
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('127.0.0.1', $user->last_login_ip);

        $this->assertDatabaseHas('audit_logs', ['event_type' => 'user.login']);
    }

    #[Test]
    public function b_t23_suspended_user_is_not_logged_in_and_sees_status(): void
    {
        $this->insertUser('09123456789', status: 'suspended');

        $this->post('/auth/otp/send', ['phone' => '09123456789']);
        $code = $this->sms->lastCode();

        $response = $this->post(route('auth.otp.verify'), ['code' => $code]);

        $response->assertOk();
        $response->assertSee('تعلیق');
        $response->assertSee('نقض قواعد آگهی');
        $this->assertGuest();
        $response->assertSessionMissing('reg.phone_verified');
    }

    #[Test]
    public function b_t24_soft_deleted_user_gets_support_message_and_cannot_register(): void
    {
        $this->insertUser('09123456789', softDelete: true);

        $this->post('/auth/otp/send', ['phone' => '09123456789']);
        $code = $this->sms->lastCode();

        $response = $this->post(route('auth.otp.verify'), ['code' => $code]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $response->assertSessionMissing('reg.phone_verified');
        $this->assertGuest();
    }

    #[Test]
    public function flow_does_not_leak_code_into_http_response(): void
    {
        $this->post('/auth/otp/send', ['phone' => '09123456789']);
        $code = $this->sms->lastCode();

        $response = $this->post(route('auth.otp.verify'), ['code' => $code]);
        $content = (string) ($response->getContent() ?? '');
        $this->assertStringNotContainsString($code, $content);
    }

    #[Test]
    public function login_page_renders_with_phone_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('/auth/otp/send', false)
            ->assertSee('شماره موبایل');
    }
}
