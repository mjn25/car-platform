<?php

namespace Tests\Feature\Identity;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Http\Controllers\SessionController;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * B §6.B5.7 (US-B-09): خروج از سایر دستگاه‌ها — همه ردیف‌های sessions همین
 * کاربر به‌جز نشست جاری حذف می‌شوند؛ نشست کاربر دیگر دست‌نخورده می‌ماند.
 */
final class SessionLogoutTest extends TestCase
{
    use RefreshDatabase;

    private int $userSeq = 0;

    private int $termsDocId;

    private int $privacyDocId;

    protected function setUp(): void
    {
        parent::setUp();

        // B §4.5: the production session driver is the database; the array
        // driver of the test env regenerates ids between requests, so this
        // story is exercised with the real (database) driver
        config(['session.driver' => 'database']);

        $this->termsDocId = TermsService::seedInitialVersion('terms', 'شرایط استفاده', 'متن شرایط نسخه یک')->id;
        $this->privacyDocId = TermsService::seedInitialVersion('privacy', 'سیاست حریم خصوصی', 'متن حریم خصوصی نسخه یک')->id;
    }

    private function makeAcceptedUser(array $overrides = []): User
    {
        $user = User::create(array_merge([
            'name' => 'کاربر نشست',
            'phone' => sprintf('091%08d', ++$this->userSeq),
            'phone_verified_at' => now(),
            'type' => 'personal',
            'status' => 'active',
            'city_id' => null,
        ], $overrides));

        $now = now()->format('Y-m-d H:i:s.u');
        foreach ([$this->termsDocId, $this->privacyDocId] as $docId) {
            DB::table('terms_acceptances')->insert([
                'user_id' => $user->id,
                'terms_document_id' => $docId,
                'type' => $docId === $this->termsDocId ? 'terms' : 'privacy',
                'version' => '0.1',
                'body_sha256' => (string) DB::table('terms_documents')->where('id', $docId)->value('body_sha256'),
                'ip' => '127.0.0.1',
                'user_agent' => 'test',
                'accepted_at' => $now,
            ]);
        }

        return $user;
    }

    private function insertSession(string $id, ?int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test-agent',
            'payload' => base64_encode('x'),
            'last_activity' => time(),
        ]);
    }

    #[Test]
    public function guests_are_kept_out(): void
    {
        $this->post('/account/sessions/logout-others')->assertRedirect(route('login'));
    }

    #[Test]
    public function logout_others_deletes_only_this_users_other_sessions(): void
    {
        $user = $this->makeAcceptedUser();
        $other = $this->makeAcceptedUser();

        $this->insertSession('other-device-row', (int) $user->id);
        $this->insertSession('someone-else-row', (int) $other->id);

        $this->actingAs($user)
            ->post('/account/sessions/logout-others')
            ->assertRedirect(route('account.profile.form'))
            ->assertSessionHas('status', __('identity.account.others_logged_out'));

        // scope check: the other device of THIS user is gone, the other
        // user's session is untouched. (In the test env every top-level
        // request starts a FRESH session — the feature-test cookie jar does
        // not carry the session cookie across calls — so the POST's own row
        // is the only one of this user left. The exact `id != current`
        // survival is covered by the direct-controller test below.)
        $this->assertFalse(DB::table('sessions')->where('id', 'other-device-row')->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 'someone-else-row')->exists());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());

        $this->assertAuthenticatedAs($user); // the current session stays alive
    }

    #[Test]
    public function the_current_session_row_survives_the_cleanup(): void
    {
        $user = $this->makeAcceptedUser();

        // direct controller invocation with a controlled session id: proves
        // the `id != current` filter keeps the CURRENT row of this user
        // (a feature test cannot pin the session cookie across requests;
        // Store::isValidId requires 40+ alnum chars)
        $currentRowId = str_repeat('c', 40);
        $store = app('session')->driver('database');
        $store->setId($currentRowId);

        $request = Request::create('/account/sessions/logout-others', 'POST');
        $request->setLaravelSession($store);
        $request->setUserResolver(fn (): User => $user);

        $this->insertSession($currentRowId, (int) $user->id);
        $this->insertSession('other-device-row', (int) $user->id);
        $this->insertSession('someone-else-row', 999999);

        (new SessionController)->logoutOthers($request);

        $this->assertTrue(DB::table('sessions')->where('id', $currentRowId)->exists());
        $this->assertFalse(DB::table('sessions')->where('id', 'other-device-row')->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 'someone-else-row')->exists());
    }

    #[Test]
    public function a_user_with_pending_terms_is_diverted_before_any_deletion(): void
    {
        $user = $this->makeAcceptedUser();
        DB::table('terms_acceptances')->delete();

        $this->insertSession('other-device-row', (int) $user->id);

        $this->actingAs($user)
            ->post('/account/sessions/logout-others')
            ->assertRedirect(route('terms.accept.form'));

        // terms.accepted middleware ran first: the marker row was NOT deleted
        // (the POST's own auto-written session row is irrelevant here)
        $this->assertTrue(DB::table('sessions')->where('id', 'other-device-row')->exists());
    }
}
