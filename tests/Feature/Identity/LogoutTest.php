<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §5/§6.B1: logout — POST only (CSRF), session invalidated, non-critical
 * user.logout audit log, back to the login page. A user held on the
 * acceptance form must still be able to log out.
 */
final class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک');
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک');
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'کاربر آزمون',
            'phone' => '09122223344',
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => 'active',
        ]);
    }

    private function acceptVersionOne(User $user): void
    {
        foreach (DB::table('terms_documents')->whereIn('type', ['terms', 'privacy'])->where('version', '0.1')->get() as $doc) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id,
                'terms_document_id' => $doc->id,
                'type' => $doc->type,
                'version' => $doc->version,
                'body_sha256' => $doc->body_sha256,
                'accepted_at' => now('UTC'),
            ]);
        }
    }

    #[Test]
    public function guests_cannot_logout(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }

    #[Test]
    public function a_logged_in_user_is_logged_out_and_audited(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        // session auth is gone: the next request behaves as a guest
        $this->get('/terms/accept')->assertRedirect(route('login'));

        $log = DB::table('audit_logs')->where('event_type', 'user.logout')->first();
        $this->assertNotNull($log);
        $this->assertSame((string) $user->id, (string) $log->subject_id);
        $this->assertStringNotContainsString('09122223344', (string) $log->meta);
    }

    #[Test]
    public function a_user_held_on_the_acceptance_form_can_still_logout(): void
    {
        $user = $this->makeUser();
        $this->acceptVersionOne($user);
        // publish a new version → the user is held on /terms/accept
        DB::table('terms_documents')->where('type', 'terms')
            ->update(['effective_at' => now('UTC')->subMinute()->format('Y-m-d H:i:s')]);
        $now = now('UTC')->format('Y-m-d H:i:s');
        DB::table('terms_documents')->insert([
            'type' => 'terms', 'version' => '0.2', 'title' => 'شرایط استفاده',
            'body' => 'متن نسخه دو', 'body_sha256' => hash('sha256', 'متن نسخه دو'),
            'status' => 'published', 'requires_reacceptance' => true,
            'published_at' => $now, 'effective_at' => $now, 'created_at' => $now,
        ]);

        $this->actingAs($user);
        $this->get('/')->assertRedirect(route('terms.accept.form'));

        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->get('/terms/accept')->assertRedirect(route('login'));
        $this->assertNotNull(DB::table('audit_logs')->where('event_type', 'user.logout')->first());
    }
}
