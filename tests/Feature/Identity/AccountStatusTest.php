<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §6.B5.8/§6.B7 (US-B-08): حسابی که وضعیتش از active خارج شود در اولین
 * درخواست بعدی از نشست خارج می‌شود؛ پیام عمومی (بدون دلیل داخلی)؛ /logout
 * و /terms/accept بدون گارد user.active برای کاربر held آزاد می‌مانند.
 */
final class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    private function makeAcceptedUser(string $status = 'active', array $overrides = []): User
    {
        $termsDocId = TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن شرایط نسخه یک')->id;
        $privacyDocId = TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک')->id;

        $user = User::create(array_merge([
            'name' => 'کاربر وضعیت',
            'phone' => sprintf('091%08d', random_int(1, 99999999)),
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => $status,
            'status_reason' => $status === 'active' ? null : 'نقض قواعد داخلی',
            'city_id' => null,
        ], $overrides));

        $now = now()->format('Y-m-d H:i:s.u');
        foreach ([$termsDocId, $privacyDocId] as $docId) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id,
                'terms_document_id' => $docId,
                'type' => $docId === $termsDocId ? 'terms' : 'privacy',
                'version' => '0.1',
                'body_sha256' => (string) DB::table('terms_documents')->where('id', $docId)->value('body_sha256'),
                'ip' => '127.0.0.1',
                'user_agent' => 'test',
                'accepted_at' => $now,
            ]);
        }

        return $user;
    }

    #[Test]
    public function suspended_user_is_logged_out_on_the_next_request(): void
    {
        $user = $this->makeAcceptedUser('suspended');

        $this->actingAs($user)
            ->get('/account/profile')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('identity.account.inactive'));

        $this->assertGuest();
        // the internal reason must not leak to the session/page
        $this->assertStringNotContainsString(
            'نقض قواعد داخلی',
            (string) session('status')
        );
    }

    #[Test]
    public function banned_user_is_logged_out_on_the_next_request(): void
    {
        $user = $this->makeAcceptedUser('banned');

        $this->actingAs($user)
            ->put('/account/profile', ['name' => 'نام جدید'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame('کاربر وضعیت', DB::table('users')->where('id', $user->id)->value('name'));
    }

    #[Test]
    public function active_user_is_unaffected(): void
    {
        $user = $this->makeAcceptedUser('active');

        $this->actingAs($user)->get('/account/profile')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function logout_stays_reachable_for_a_suspended_user(): void
    {
        $user = $this->makeAcceptedUser('suspended');

        // /logout is exempt from user.active (B §6.B5: leaving must always work)
        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
