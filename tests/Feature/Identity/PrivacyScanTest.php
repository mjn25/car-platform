<?php

namespace Tests\Feature\Identity;

use App\Modules\Identity\Support\Sms\SmsDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FakeSmsDriver;
use Tests\TestCase;

/**
 * B §6.B1 / B-T31: the OTP code and the full phone number never appear in
 * audit_logs, HTTP responses, or the application log — the only sanctioned
 * exception is the LogSmsDriver line itself (local/testing), which logs the
 * code with a MASKED phone.
 */
final class PrivacyScanTest extends TestCase
{
    use RefreshDatabase;

    private FakeSmsDriver $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new FakeSmsDriver;
        $this->app->bind(SmsDriver::class, fn () => $this->sms);
    }

    #[Test]
    public function b_t31_code_and_phone_stay_out_of_audit_responses_and_logs(): void
    {
        $phone = '09120001111';

        $send = $this->post('/auth/otp/send', ['phone' => $phone]);
        $code = $this->sms->lastCode();
        $this->assertNotNull($code);

        $verifyForm = $this->get('/auth/otp/verify');
        $verify = $this->post('/auth/otp/verify', ['code' => $code]);

        // 1) audit_logs: neither the code nor the full phone in any row/column
        foreach (DB::table('audit_logs')->get() as $row) {
            $dump = json_encode($row, JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString($code, $dump);
            $this->assertStringNotContainsString($phone, $dump);
        }

        // 2) HTTP responses: neither the code nor the full phone
        foreach ([$send->getContent(), $verifyForm->getContent(), $verify->getContent()] as $html) {
            $this->assertStringNotContainsString($code, $html);
            $this->assertStringNotContainsString($phone, $html);
        }

        // 3) application log: only a LogSmsDriver line may hold the code and
        //    no line at all may hold the full phone (the driver masks it)
        foreach (File::glob(storage_path('logs').'/laravel-*.log') as $logFile) {
            foreach (File::lines($logFile) as $line) {
                if (str_contains($line, $code)) {
                    $this->assertStringContainsString('OTP SMS (log driver)', $line);
                }
                $this->assertStringNotContainsString($phone, $line);
            }
        }
    }
}
