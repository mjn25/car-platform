<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\Phone;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Identity\Support\OtpException;
use App\Modules\Identity\Support\OtpService;
use App\Modules\Identity\Support\Sms\SmsDeliveryException;
use App\Modules\Identity\Support\Sms\SmsDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §۴.۳/§۶.B1 / B-T01 تا B-T14: هسته OTP — تولید، ذخیره هش‌شده، سقف‌ها، قفل‌ها.
 * لایه HTTP (نشست/کنترلر) استوری بعدی است؛ اینجا منطق سرویس.
 */
final class OtpTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsDriver $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new FakeSmsDriver;
        $this->app->bind(SmsDriver::class, fn () => $this->sms);
    }

    private function send(string $phone, string $ip = '198.51.100.7'): void
    {
        OtpService::send($phone, $ip);
    }

    private function verify(string $phone, string $code, string $ip = '198.51.100.7'): void
    {
        OtpService::verify($phone, $code, $ip);
    }

    /** ردیف OTP قدیمی برای آزمون سقف‌ها؛ code هش درست می‌گیرد. */
    private function insertRow(string $phone, string $ip, int $minutesAgo, string $code = '123456', ?int $expiresInMinutes = 2): int
    {
        $now = Carbon::now('UTC')->subMinutes($minutesAgo);

        return (int) DB::table('otp_codes')->insertGetId([
            'phone' => $phone,
            'code_hash' => hash_hmac('sha256', $phone.'|'.$code, config('security.otp_pepper')),
            'expires_at' => $now->copy()->addMinutes($expiresInMinutes)->format('Y-m-d H:i:s.u'),
            'attempts' => 0,
            'consumed_at' => null,
            'invalidated_at' => null,
            'ip' => $ip,
            'created_at' => $now->format('Y-m-d H:i:s.u'),
        ]);
    }

    #[Test]
    public function b_t01_persian_digits_phone_is_normalized_into_row(): void
    {
        $this->send('۰۹۱۲۳۴۵۶۷۸۹');

        $this->assertDatabaseHas('otp_codes', ['phone' => '09123456789']);
        $row = DB::table('otp_codes')->first();
        $this->assertSame('198.51.100.7', $row->ip);
        $this->assertNotNull($row->expires_at);
    }

    #[Test]
    public function b_t02_invalid_phone_is_rejected_without_creating_row(): void
    {
        try {
            $this->send('0912345');
            $this->fail('Expected OtpException.');
        } catch (OtpException $e) {
            $this->assertSame('invalid_phone', $e->reason);
        }

        $this->assertDatabaseCount('otp_codes', 0);
    }

    #[Test]
    public function b_t03_second_send_within_cooldown_is_rejected_with_seconds_left(): void
    {
        $this->send('09123456789');

        try {
            $this->send('09123456789');
            $this->fail('Expected OtpException.');
        } catch (OtpException $e) {
            $this->assertSame('cooldown', $e->reason);
            $this->assertGreaterThan(0, $e->secondsLeft);
        }

        $this->assertDatabaseCount('otp_codes', 1);
    }

    #[Test]
    public function b_t04_hourly_phone_cap_and_per_minute_ip_cap_are_enforced(): void
    {
        // سه ارسال قبلی در ساعت همین شماره (قدیمی‌تر از cooldown)
        for ($i = 1; $i <= 3; $i++) {
            $this->insertRow('09123456789', '198.51.100.7', $i * 5);
        }

        try {
            $this->send('09123456789');
            $this->fail('Expected phone hourly limit.');
        } catch (OtpException $e) {
            $this->assertSame('phone_hourly_limit', $e->reason);
        }
        $this->assertDatabaseCount('otp_codes', 3);

        // پنجمین درخواست یک IP در دقیقه → سقف دقیقه‌ای را برای بازتولید دقیق B-T04 روی ۴ می‌گذاریم
        Settings::set('otp.max_send_per_ip_per_minute', 4, 1, 'کاهش سقف دقیقه‌ای IP برای آزمون');
        for ($i = 1; $i <= 4; $i++) {
            $this->insertRow('0935000000'.$i, '203.0.113.9', 0);
        }

        try {
            $this->send('09359999999', '203.0.113.9');
            $this->fail('Expected IP per-minute limit.');
        } catch (OtpException $e) {
            $this->assertSame('ip_minute_limit', $e->reason);
        }
    }

    #[Test]
    public function b_t04_ip_daily_cap_is_enforced(): void
    {
        Settings::set('otp.max_send_per_ip_per_day', 5, 1, 'کاهش سقف روزانه IP برای آزمون');

        // پنج ارسال برای یک IP در ۲۴ ساعت گذشته اما خارج از پنجره دقیقه
        for ($i = 1; $i <= 5; $i++) {
            $this->insertRow('0935000000'.$i, '203.0.113.9', $i * 10);
        }

        try {
            $this->send('09359999999', '203.0.113.9');
            $this->fail('Expected IP daily limit.');
        } catch (OtpException $e) {
            $this->assertSame('ip_daily_limit', $e->reason);
        }
    }

    #[Test]
    public function b_t05_new_send_invalidates_previous_code_and_old_code_fails(): void
    {
        $this->send('09123456789');
        $oldCode = $this->sms->lastCode();

        // cooldown از ردیف آخر محاسبه می‌شود؛ ردیف اول را قدیمی می‌کنیم
        DB::table('otp_codes')->update(['created_at' => Carbon::now('UTC')->subMinutes(5)->format('Y-m-d H:i:s.u')]);

        $this->send('09123456789');
        $newCode = $this->sms->lastCode();
        $this->assertNotSame($oldCode, $newCode);

        $rows = DB::table('otp_codes')->orderBy('id')->get();
        $this->assertNotNull($rows[0]->invalidated_at);
        $this->assertNull($rows[1]->invalidated_at);

        // تأیید با کد قبلی رد می‌شود
        try {
            $this->verify('09123456789', $oldCode);
            $this->fail('Expected rejection of old code.');
        } catch (OtpException $e) {
            $this->assertSame('wrong_code', $e->reason);
        }
    }

    #[Test]
    public function b_t06_global_hourly_cap_hits_public_message_and_audit_event(): void
    {
        Settings::set('otp.global_max_send_per_hour', 10, 1, 'کاهش سقف کل برای آزمون محدودیت');

        // ده ارسال در ساعت گذشته با شماره‌های مختلف (خارج از پنجره دقیقه)
        for ($i = 1; $i <= 10; $i++) {
            $this->insertRow('0935000000'.$i, '203.0.113.9', 2);
        }

        try {
            $this->send('09359999999', '203.0.113.9');
            $this->fail('Expected global limit.');
        } catch (OtpException $e) {
            $this->assertSame('global_limit', $e->reason);
        }

        $this->assertDatabaseHas('audit_logs', ['event_type' => 'otp.global_limit_hit']);
    }

    #[Test]
    public function b_t07_sms_failure_invalidates_row_and_records_no_cooldown(): void
    {
        $this->sms->shouldFail = true;

        try {
            $this->send('09123456789');
            $this->fail('Expected send failure.');
        } catch (OtpException $e) {
            $this->assertSame('send_failed', $e->reason);
        }

        // ردیف ناموفق در سقف‌ها و cooldown حساب نمی‌شود
        $this->assertDatabaseCount('otp_codes', 0);

        // ارسال مجدد بلافاصله ممکن است (cooldown ثبت نشده)
        $this->sms->shouldFail = false;
        $this->send('09123456789');
        $this->assertDatabaseCount('otp_codes', 1);
    }

    #[Test]
    public function b_t09_code_is_stored_hashed_and_phone_salted(): void
    {
        $this->send('09123456789');
        $code = $this->sms->lastCode();

        $row = DB::table('otp_codes')->first();
        $columns = collect(DB::select('PRAGMA table_info(otp_codes)'))->pluck('name');
        $this->assertFalse($columns->contains('code'));
        $this->assertTrue($columns->contains('code_hash'));

        // هش وابسته به شماره است: همان کد برای دو شماره → دو هش متفاوت
        $this->assertNotSame(
            hash_hmac('sha256', '09120000000|'.$code, config('security.otp_pepper')),
            hash_hmac('sha256', '09130000000|'.$code, config('security.otp_pepper'))
        );

        $this->assertSame(
            hash_hmac('sha256', '09123456789|'.$code, config('security.otp_pepper')),
            $row->code_hash
        );
    }

    #[Test]
    public function b_t10_correct_code_is_consumed_once(): void
    {
        $this->send('09123456789');
        $code = $this->sms->lastCode();

        $this->verify('09123456789', $code);

        $row = DB::table('otp_codes')->first();
        $this->assertNotNull($row->consumed_at);

        // استفاده دوباره همان کد رد می‌شود
        try {
            $this->verify('09123456789', $code);
            $this->fail('Expected reuse rejection.');
        } catch (OtpException $e) {
            $this->assertSame('expired', $e->reason);
        }
    }

    #[Test]
    public function b_t11_expired_code_is_rejected(): void
    {
        $this->insertRow('09123456789', '198.51.100.7', 10, '123456', -1);

        try {
            $this->verify('09123456789', '123456');
            $this->fail('Expected expiry rejection.');
        } catch (OtpException $e) {
            $this->assertSame('expired', $e->reason);
        }
    }

    #[Test]
    public function b_t12_max_attempts_invalidate_code_even_for_correct_code(): void
    {
        Settings::set('otp.max_attempts_per_code', 3, 1, 'کاهش سقف تلاش برای آزمون قفل');

        $this->send('09123456789');
        $code = $this->sms->lastCode();

        for ($left = 2; $left >= 0; $left--) {
            try {
                $this->verify('09123456789', '000000');
                $this->fail('Expected wrong-code rejection.');
            } catch (OtpException $e) {
                $this->assertSame('wrong_code', $e->reason);
                $this->assertSame($left, $e->attemptsLeft);
            }
        }

        // ششمین — حتی با کد درست — رد می‌شود
        try {
            $this->verify('09123456789', $code);
            $this->fail('Expected attempts exhaustion.');
        } catch (OtpException $e) {
            $this->assertSame('too_many_attempts', $e->reason);
        }

        $this->assertSame(3, (int) DB::table('otp_codes')->value('attempts'));
    }

    #[Test]
    public function b_t13_second_consumer_of_the_same_code_is_rejected(): void
    {
        $this->send('09123456789');
        $code = $this->sms->lastCode();

        $this->verify('09123456789', $code);

        // رقابت: مصرف‌کننده دوم (اتمیک بودن UPDATE)
        try {
            $this->verify('09123456789', $code);
            $this->fail('Expected race rejection.');
        } catch (OtpException $e) {
            $this->assertSame('expired', $e->reason);
        }

        $this->assertDatabaseCount('otp_codes', 1);
    }

    #[Test]
    public function b_t14_repeated_failures_lock_phone_and_log_otp_locked(): void
    {
        Settings::set('otp.phone_fail_lock_threshold', 5, 1, 'کاهش آستانه قفل برای آزمون');

        $this->send('09123456789');

        for ($i = 0; $i < 5; $i++) {
            try {
                $this->verify('09123456789', '000000');
                $this->fail('Expected wrong-code rejection.');
            } catch (OtpException $e) {
                $this->assertSame('wrong_code', $e->reason);
            }
        }

        // قفل فعال شده باشد
        $this->assertNotNull(Cache::get('lock:phone:'.Phone::hash('09123456789')));

        try {
            $this->verify('09123456789', '000000');
            $this->fail('Expected lock.');
        } catch (OtpException $e) {
            $this->assertSame('locked', $e->reason);
        }

        $this->assertDatabaseHas('audit_logs', ['event_type' => 'otp.locked']);
    }

    #[Test]
    public function b_t14_ip_failures_lock_ip(): void
    {
        Settings::set('otp.ip_fail_lock_threshold', 20, 1, 'کاهش آستانه قفل IP برای آزمون');

        // بیست خطا روی یک IP با شماره‌های مختلف (هر شماره زیر آستانه قفل خودش)
        for ($i = 1; $i <= 20; $i++) {
            $phone = '0935'.str_pad((string) $i, 7, '0', STR_PAD_LEFT);
            $this->insertRow($phone, '203.0.113.9', 3, '123456', 10);

            try {
                $this->verify($phone, '000000', '203.0.113.9');
                $this->fail('Expected wrong-code rejection.');
            } catch (OtpException $e) {
                $this->assertSame('wrong_code', $e->reason);
            }
        }

        $this->assertNotNull(Cache::get('lock:ip:203.0.113.9'));

        try {
            $this->send('09123456789', '203.0.113.9');
            $this->fail('Expected IP lock.');
        } catch (OtpException $e) {
            $this->assertSame('locked', $e->reason);
        }
    }

    #[Test]
    public function b_t01_persian_digits_code_is_normalized_on_verify(): void
    {
        $this->send('09123456789');
        $code = $this->sms->lastCode();
        $persian = (string) preg_replace_callback('/\d/', fn ($m) => mb_chr(mb_ord($m[0]) - 48 + 0x06F0), $code);

        $this->verify('09123456789', $persian);

        $this->assertNotNull(DB::table('otp_codes')->value('consumed_at'));
    }

    #[Test]
    public function audit_log_never_contains_raw_phone_or_code(): void
    {
        $this->send('09123456789');

        $row = DB::table('audit_logs')->where('event_type', 'otp.sent')->first();
        $this->assertNotNull($row);

        $meta = json_decode((string) $row->meta, true);
        $this->assertSame(Phone::hash('09123456789'), $meta['phone_hash']);
        $this->assertStringNotContainsString('09123456789', (string) $row->meta);
        $this->assertStringNotContainsString($this->sms->lastCode(), (string) $row->meta);
    }
}

/**
 * درایور پیامک جعلی برای تست‌ها: پیام‌ها را نگه می‌دارد یا خطا می‌دهد.
 */
final class FakeSmsDriver implements SmsDriver
{
    /** @var list<array{phone: string, message: string}> */
    public array $sent = [];

    public bool $shouldFail = false;

    public function send(string $phone, string $message): void
    {
        if ($this->shouldFail) {
            throw new SmsDeliveryException('simulated sms failure');
        }

        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    public function name(): string
    {
        return 'fake';
    }

    public function lastCode(): ?string
    {
        if ($this->sent === []) {
            return null;
        }

        preg_match('/\b(\d{6})\b/', $this->sent[count($this->sent) - 1]['message'], $m);

        return $m[1] ?? null;
    }
}
