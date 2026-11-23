<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §6.B1 (B-T27): a logged-in user who has not accepted the current terms
 * version (requires_reacceptance) is held on /terms/accept until acceptance;
 * terms/privacy pages stay readable meanwhile.
 */
final class AcceptTermsFlowTest extends TestCase
{
    use RefreshDatabase;

    private int $termsDocId;

    private string $termsShaV1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->termsDocId = TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن نسخه یک')->id;
        TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک');
        $this->termsShaV1 = (string) DB::table('terms_documents')->where('id', $this->termsDocId)->value('body_sha256');
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'کاربر آزمون',
            'phone' => '09121112233',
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

    private function publishV2(): int
    {
        // backdate v0.1 so current() is deterministic (second-precision ties
        // make orderByDesc ambiguous)
        DB::table('terms_documents')->where('type', 'terms')
            ->update(['effective_at' => now('UTC')->subMinute()->format('Y-m-d H:i:s')]);
        $now = now('UTC')->format('Y-m-d H:i:s');

        return (int) DB::table('terms_documents')->insertGetId([
            'type' => 'terms', 'version' => '0.2', 'title' => 'شرایط استفاده',
            'body' => 'متن نسخه دو', 'body_sha256' => hash('sha256', 'متن نسخه دو'),
            'status' => 'published', 'requires_reacceptance' => true,
            'published_at' => $now, 'effective_at' => $now, 'created_at' => $now,
        ]);
    }

    #[Test]
    public function guests_are_kept_out_of_the_acceptance_flow(): void
    {
        $this->get('/terms/accept')->assertRedirect(route('login'));
        $this->post('/terms/accept', ['accept_terms' => '1'])->assertRedirect(route('login'));
    }

    #[Test]
    public function a_user_without_pending_terms_is_not_blocked(): void
    {
        $user = $this->makeUser();
        $this->acceptVersionOne($user);
        $this->actingAs($user);

        $this->get('/')->assertOk();
        $this->get('/terms/accept')->assertRedirect('/');
    }

    #[Test]
    public function b_t27_reacceptance_required_version_holds_the_user(): void
    {
        $user = $this->makeUser();
        $this->acceptVersionOne($user);
        $this->publishV2();
        $this->actingAs($user);

        // any other route is blocked until acceptance
        $this->get('/')->assertRedirect(route('terms.accept.form'));

        // the acceptance form and the public terms pages stay readable
        $response = $this->get('/terms/accept');
        $response->assertOk();
        $response->assertSee('متن نسخه دو');
        $response->assertSee('name="terms_doc_ids[]"', false);

        $this->get('/terms/0.2')->assertOk();
    }

    #[Test]
    public function b_t20_stale_versions_in_the_acceptance_post_are_rejected(): void
    {
        $user = $this->makeUser();
        $this->acceptVersionOne($user);
        $newDocId = $this->publishV2();
        $this->actingAs($user);

        // hidden values captured before v0.2 was published
        $stale = [
            'accept_terms' => '1',
            'terms_doc_ids' => [$this->termsDocId],
            'terms_version_ids' => ['0.1'],
            'terms_sha256s' => [$this->termsShaV1],
        ];

        $response = $this->post('/terms/accept', $stale);

        $response->assertRedirect(route('terms.accept.form'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('terms_acceptances', ['terms_document_id' => $newDocId]);
        $this->get('/')->assertRedirect(route('terms.accept.form'));
    }

    #[Test]
    public function accepting_the_new_version_unblocks_the_user(): void
    {
        $user = $this->makeUser();
        $this->acceptVersionOne($user);
        $newDocId = $this->publishV2();
        $this->actingAs($user);

        $response = $this->post('/terms/accept', [
            'accept_terms' => '1',
            'terms_doc_ids' => [$newDocId],
            'terms_version_ids' => ['0.2'],
            'terms_sha256s' => [hash('sha256', 'متن نسخه دو')],
        ]);

        $response->assertRedirect('/');

        $row = DB::table('terms_acceptances')->where('user_id', $user->id)->where('terms_document_id', $newDocId)->first();
        $this->assertNotNull($row);
        $this->assertSame('0.2', $row->version);
        $this->assertSame(hash('sha256', 'متن نسخه دو'), $row->body_sha256);
        $this->assertNotNull($row->accepted_at);
        $this->assertSame('127.0.0.1', $row->ip);

        // exactly one new terms.accepted audit log, without any PII
        $log = DB::table('audit_logs')->where('event_type', 'terms.accepted')
            ->orderByDesc('id')->first();
        $this->assertSame('0.2', json_decode((string) $log->meta, true)['version']);
        $this->assertStringNotContainsString('09121112233', (string) $log->meta);

        $this->get('/')->assertOk();
    }

    #[Test]
    public function missing_checkbox_is_rejected(): void
    {
        $user = $this->makeUser();
        $this->publishV2();
        $this->actingAs($user);

        $this->post('/terms/accept', [
            'terms_doc_ids' => [DB::table('terms_documents')->where('version', '0.2')->value('id')],
            'terms_version_ids' => ['0.2'],
            'terms_sha256s' => [hash('sha256', 'متن نسخه دو')],
        ])->assertRedirect(route('terms.accept.form'))->assertSessionHasErrors(['accept_terms']);

        $this->assertSame(0, DB::table('terms_acceptances')->where('version', '0.2')->count());
    }
}
