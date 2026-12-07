<?php

namespace Tests\Feature\Panels;

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module J — the two panels are SEPARATE surfaces with server-side
 * routing rules (J §2): a personal user who opens /showroom/* is softly
 * redirected to /panel (and the reverse for business users), a type
 * change by the admin lands the NEXT request in the right panel without
 * killing the session, ad paths resolve only for the owner, and every
 * panel page requires login and sends noindex/no-store (J-T01..T04).
 * The shared WRITE routes of module E are exempt from the redirect.
 */
final class PanelSeparationTest extends AdImageTestCase
{
    protected function showroomUser(): User
    {
        $user = $this->makeUser();
        DB::table('users')->where('id', $user->id)->update(['type' => 'showroom']);

        return $user->refresh();
    }

    #[Test]
    public function j_t01_each_type_is_softly_redirected_to_its_own_panel(): void
    {
        $this->actingAs($this->user);
        $this->get('/showroom')->assertRedirect('/panel');
        $this->get('/showroom/ads')->assertRedirect('/panel/ads');
        $this->get('/showroom/messages')->assertRedirect('/panel/messages');

        $business = $this->showroomUser();
        $this->actingAs($business);
        $this->get('/panel')->assertRedirect('/showroom');
        $this->get('/panel/ads')->assertRedirect('/showroom/ads');
        $this->get('/panel/messages')->assertRedirect('/showroom/messages');

        // the shared write/detail routes of module E are NOT redirected
        $this->get('/panel/ads/create')->assertRedirect(); // the create route starts a draft and lands on its form
        $ad = $this->activeAd();
        $this->get("/panel/ads/{$ad->id}")->assertOk(); // detail page serves both types
    }

    #[Test]
    public function j_t02_a_type_change_lands_the_next_request_in_the_right_panel(): void
    {
        $this->actingAs($this->user); // session alive
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh(); // production re-reads the user per request

        $this->get('/panel')->assertRedirect('/showroom');
        $this->get('/showroom')->assertOk(); // the SAME session, not logged out
    }

    #[Test]
    public function j_t03_an_ad_path_resolves_only_for_the_owner(): void
    {
        $owner = $this->user;
        $this->actingAs($owner);
        $ad = $this->activeAd();
        $other = $this->makeUser();
        $this->actingAs($other);

        $this->get("/panel/ads/{$ad->id}")->assertNotFound();
        $this->get("/panel/ads/{$ad->id}/edit")->assertNotFound();
    }

    #[Test]
    public function j_t04_panels_require_login_and_send_noindex_no_store(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->get('/showroom')->assertRedirect('/login');

        $this->actingAs($this->user);
        $panel = $this->get('/panel');
        $panel->assertOk();
        $this->assertStringContainsString('noindex', (string) $panel->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $panel->headers->get('Cache-Control'));

        $business = $this->showroomUser();
        $this->actingAs($business);
        $showroom = $this->get('/showroom');
        $showroom->assertOk();
        $this->assertStringContainsString('noindex', (string) $showroom->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $showroom->headers->get('Cache-Control'));
    }
}
