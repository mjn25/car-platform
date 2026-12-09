<?php

namespace Tests\Feature\Design;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * DS-08 (§21) — the user auth surfaces (login, OTP verify, register,
 * status, re-acceptance) restyled on the DS form-card language while every
 * B contract (routes, field names, masked phone, session roles) stays
 * intact — the B suites keep pinning those.
 */
class AuthDesignTest extends TestCase
{
    use RefreshDatabase;

    /** DS-T49 — DoD #5: EVERY auth view carries NO raw Persian. */
    #[Test]
    public function the_auth_views_carry_no_persian_outside_lang(): void
    {
        $base = dirname(__DIR__, 3).'/resources/views';
        $views = glob($base.'/auth/*.blade.php');
        $this->assertGreaterThanOrEqual(5, count($views), 'the auth views must all be scanned');
        foreach ($views as $path) {
            $rel = str_replace(dirname(__DIR__, 3).'/', '', $path);
            $code = (string) preg_replace('/{{--.*?--}}/s', '', (string) file_get_contents($path));
            preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $code, $m);
            $this->assertSame([], $m, "raw Persian outside lang: $rel");
        }
    }

    /** DS-T50 — the login renders the §21 centered form card on the 520 shell. */
    #[Test]
    public function the_login_renders_the_reference_form_card(): void
    {
        $html = (string) $this->get(route('login'))
            ->assertOk()
            ->getContent();

        // the §21 card recipe, the 520 shell and the logo mount
        $this->assertStringContainsString('rounded-2xl bg-paper px-4 pt-[15px] pb-[7px] shadow-card', $html);
        $this->assertStringContainsString('max-w-[520px]', $html);
        $this->assertStringContainsString('mx-auto min-h-dvh', $html);
        // Input2 + Btn + the haptic contract of the submit control
        $this->assertStringContainsString('name="phone"', $html);
        $this->assertStringContainsString(__('identity.auth.phone_label'), $html);
        $this->assertStringContainsString('data-haptic="6"', $html);
        // the B contract: the POST target stays the otp.send route
        $this->assertStringContainsString('/auth/otp/send', $html);
    }

    /** DS-T51 — the OTP step shows the masked phone, never the full number. */
    #[Test]
    public function the_otp_step_renders_the_masked_phone_only(): void
    {
        $this->post('/auth/otp/send', ['phone' => '09123456789']);

        $html = (string) $this->get(route('auth.otp.verify.form'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('0912***6789', $html);
        $this->assertStringNotContainsString('09123456789', $html);
        $this->assertStringContainsString(__('identity.auth.code_label'), $html);
        $this->assertStringContainsString('autocomplete="one-time-code"', $html);
    }
}
