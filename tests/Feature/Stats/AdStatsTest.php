<?php

namespace Tests\Feature\Stats;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\Totp;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdPublicResource;
use App\Modules\Ads\Support\AdPurger;
use App\Modules\Core\Support\Audit\AuditQuery;
use App\Modules\Core\Support\Numbers\FaDigits;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Support\SubscriptionService;
use App\Modules\Stats\Support\AdStatsQuery;
use App\Modules\Stats\Support\VisitorHash;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Routing\Router;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module N — the per-ad stats: the beacon, the dedupe, the phone reveal,
 * the privacy guarantees and the panel/admin reads. The beacon requests
 * carry a same-origin header and a browser UA; the visitor hash changes
 * with the Tehran day (N §4.3).
 */
final class AdStatsTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(); // a clean clock for the buckets
    }

    protected function logoutUser(): void
    {
        $this->app['auth']->guard('web')->logout();
    }

    protected function makeConfirmedAdmin(array $overrides = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'ادمین آزمون',
            'email' => 'stats-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026',
            'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => now(),
        ], $overrides))->fresh();
    }

    protected function loginSession(object $admin): string
    {
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'Correct!Pass2026'])
            ->assertRedirect(route('admin.2fa.challenge.form'));
        $code = Totp::atTime((string) $admin->fresh()->two_factor_secret, time());
        $done = $this->post('/admin/two-factor/challenge', ['code' => $code])->assertRedirect(route('admin.home'));

        return (string) ($done->getCookie(AdminAuth::COOKIE)?->getValue() ?? '');
    }

    /** A same-origin beacon POST with a browser UA. */
    protected function beacon(string $t, array $ids, array $extra = [])
    {
        return $this->post('/e', ['t' => $t, 'ids' => $ids] + $extra, [
            'Origin' => 'http://localhost',
            'User-Agent' => 'Mozilla/5.0 (test browser)',
        ]);
    }

    #[Test]
    public function n_t01_a_fresh_visitor_impression_counts_for_the_tehran_day(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000600]);

        $this->logoutUser();
        $this->beacon('imp', [$ad->id])->assertNoContent(204);

        $today = now('Asia/Tehran')->toDateString();
        $this->assertSame(1, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->where('stat_date', $today)->value('impressions'));
    }

    #[Test]
    public function n_t02_a_repeat_inside_the_dedupe_window_does_not_count(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000601]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]); // the same visitor, the same bucket

        $this->assertSame(1, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->sum('impressions'));
    }

    #[Test]
    public function n_t03_view_counts_unique_once_per_day_but_total_each_window(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000602]);

        $this->logoutUser();
        $this->beacon('view', [$ad->id]);
        // the same visitor again, past the dedupe window (30 min), same day
        Carbon::setTestNow(now()->addMinutes(31));
        $this->logoutUser();
        $this->beacon('view', [$ad->id]);

        $today = now('Asia/Tehran')->toDateString();
        $this->assertSame(2, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->where('stat_date', $today)->value('views'));
        $this->assertSame(1, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->where('stat_date', $today)->value('unique_views'));
    }

    #[Test]
    public function n_t04_only_active_ads_are_counted(): void
    {
        $draft = $this->draftAd($this->user);
        DB::table('ads')->where('id', $draft->id)->update(['status' => Ad::STATUS_PENDING_REVIEW, 'price' => 450000603]);

        $this->logoutUser();
        $this->beacon('imp', [$draft->id])->assertNoContent(204);
        $this->assertSame(0, (int) DB::table('ad_daily_stats')->where('ad_id', $draft->id)->count());
    }

    #[Test]
    public function n_t05_the_owners_own_views_are_not_counted(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000604]);
        $this->actingAs($this->user);

        /* KEEP-OWNER */ $this->beacon('view', [$ad->id])->assertNoContent(204);
        $this->assertSame(0, (int) DB::table('ad_daily_stats')->count());
    }

    #[Test]
    public function n_t06_bots_and_empty_ua_are_silently_ignored(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000605]);

        $this->post('/e', ['t' => 'imp', 'ids' => [$ad->id]], [
            'Origin' => 'http://localhost', 'User-Agent' => 'curl/8.0',
        ])->assertNoContent(204);
        $this->post('/e', ['t' => 'imp', 'ids' => [$ad->id]], [
            'Origin' => 'http://localhost', 'User-Agent' => '',
        ])->assertNoContent(204);

        $this->assertSame(0, (int) DB::table('ad_daily_stats')->count());
    }

    #[Test]
    public function n_t07_bad_shape_or_foreign_origin_gets_silent_204(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000606]);

        $tooMany = range(450000700, 450000730); // 31 ids
        $this->logoutUser();
        $this->beacon('imp', $tooMany)->assertNoContent(204);
        $this->post('/e', ['t' => 'imp', 'ids' => [$ad->id]], [
            'Origin' => 'http://evil.example', 'User-Agent' => 'Mozilla/5.0',
        ])->assertNoContent(204);
        $this->post('/e', ['t' => 'bogus', 'ids' => [$ad->id]], [
            'Origin' => 'http://localhost', 'User-Agent' => 'Mozilla/5.0',
        ])->assertNoContent(204);

        $this->assertSame(0, (int) DB::table('ad_daily_stats')->count());
    }

    #[Test]
    public function n_t08_duplicates_inside_one_request_count_once(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000607]);

        $this->logoutUser();
        $this->beacon('imp', [$ad->id, $ad->id, $ad->id])->assertNoContent(204);

        $this->assertSame(1, (int) DB::table('ad_daily_stats')->sum('impressions'));
    }

    #[Test]
    public function n_t09_the_stats_switch_off_counts_nothing(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000608]);
        $this->forceSetting('stats.enabled', false);

        $this->logoutUser();
        $this->beacon('imp', [$ad->id])->assertNoContent(204);
        $this->assertSame(0, (int) DB::table('ad_daily_stats')->count());
    }

    #[Test]
    public function n_t10_ten_ads_bump_counters_with_one_aggregate_query(): void
    {
        $ids = [];
        foreach (range(0, 9) as $i) {
            $ad = $this->activeAd();
            DB::table('ads')->where('id', $ad->id)->update(['price' => 450000609 + $i]);
            $ids[] = (int) $ad->id;
        }

        DB::enableQueryLog();
        $this->logoutUser();
        $this->beacon('imp', $ids)->assertNoContent(204);
        $log = collect(DB::getQueryLog());

        $this->assertSame(1, $log->filter(static fn (array $q): bool => str_contains($q['query'], 'ad_daily_stats'))->count());
        $this->assertSame(10, (int) DB::table('ad_daily_stats')->sum('impressions'));
    }

    #[Test]
    public function n_t11_a_db_failure_never_reaches_the_visitor(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000610]);
        Schema::drop('ad_stat_dedupe'); // break the ledger on purpose

        $this->logoutUser();
        $this->beacon('imp', [$ad->id])->assertNoContent(204); // no exception, no 500
        Schema::create('ad_stat_dedupe', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('ad_id');
            $table->tinyInteger('kind');
            $table->char('visitor_hash', 16);
            $table->unsignedInteger('bucket');
            $table->dateTime('created_at', 6);
            $table->unique(['ad_id', 'kind', 'visitor_hash', 'bucket']);
            $table->index('created_at');
        });
    }

    #[Test]
    public function n_t12_phone_reveal_returns_the_number_and_counts(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000611, 'contact_phone' => '09121234567']);

        $this->logoutUser();
        $response = $this->post('/ads/'.$ad->id.'/phone', [], [
            'X-CSRF-TOKEN' => csrf_token(), 'User-Agent' => 'Mozilla/5.0 (test browser)',
        ]);

        $response->assertOk()->assertJson(['phone' => '09121234567'])->header('Cache-Control', 'no-store');
        $this->assertSame(1, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->sum('phone_reveals'));
        $this->assertSame(1, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->sum('unique_phone_reveals'));
    }

    #[Test]
    public function n_t13_an_inactive_ad_answers_410_without_the_number(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['status' => 'expired', 'price' => 450000612]);

        $this->post('/ads/'.$ad->id.'/phone', [], [
            'X-CSRF-TOKEN' => csrf_token(), 'User-Agent' => 'Mozilla/5.0 (test browser)',
        ])->assertStatus(410);

        $this->assertSame(0, (int) DB::table('ad_daily_stats')->count());
    }

    #[Test]
    public function n_t14_more_than_twenty_reveals_per_hour_get_429(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000613]);
        $headers = ['X-CSRF-TOKEN' => csrf_token(), 'User-Agent' => 'Mozilla/5.0 (test browser)'];
        $this->logoutUser();

        for ($i = 0; $i < 20; $i++) {
            $this->post('/ads/'.$ad->id.'/phone', [], $headers)->assertOk();
        }
        $this->post('/ads/'.$ad->id.'/phone', [], $headers)->assertStatus(429);
    }

    #[Test]
    public function n_t15_the_scrape_pattern_blocks_one_hour_and_logs(): void
    {
        $this->forceSetting('stats.phone_reveal.max_distinct_ads_per_hour', 5);
        $ads = [];
        foreach (range(0, 5) as $i) {
            $ad = $this->activeAd();
            DB::table('ads')->where('id', $ad->id)->update(['price' => 450000614 + $i]);
            $ads[] = $ad;
        }
        $headers = ['X-CSRF-TOKEN' => csrf_token(), 'User-Agent' => 'Mozilla/5.0 (test browser)'];
        $this->logoutUser();

        foreach (array_slice($ads, 0, 5) as $ad) {
            $this->post('/ads/'.$ad->id.'/phone', [], $headers)->assertOk();
        }
        // the 6th distinct ad inside the hour → the block
        $this->post('/ads/'.($ads[5]->id).'/phone', [], $headers)->assertStatus(429);
        $this->assertSame(1, AuditQuery::countByEvents(['phone_reveal.blocked']));

        // the audit meta carries NO raw phone and NO raw IP
        $meta = (string) DB::table('audit_logs')->where('event_type', 'phone_reveal.blocked')->value('meta');
        $this->assertStringNotContainsString('09121234567', $meta);
        $this->assertStringNotContainsString('127.0.0.1', $meta);
    }

    #[Test]
    public function n_t16_the_phone_never_appears_in_any_public_output(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000615]);

        $show = $this->get('/ads/'.$ad->id.'-'.$ad->slug);
        $show->assertOk();
        $this->assertStringNotContainsString('09121234567', $show->getContent());
        $index = $this->get('/ads');
        $index->assertOk();
        $this->assertStringNotContainsString('09121234567', $index->getContent());
        $resource = AdPublicResource::from(Ad::query()->findOrFail($ad->id));
        $this->assertArrayNotHasKey('contact_phone', $resource);
    }

    #[Test]
    public function n_t17_the_owners_own_phone_reveal_is_not_counted(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000616]);
        $this->actingAs($this->user);

        $this->post('/ads/'.$ad->id.'/phone', [], [
            'X-CSRF-TOKEN' => csrf_token(), 'User-Agent' => 'Mozilla/5.0 (test browser)',
        ])->assertOk();

        $this->assertSame(0, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->sum('phone_reveals'));
    }

    #[Test]
    public function n_t18_a_request_without_csrf_is_rejected(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000617]);

        // Laravel's CSRF middleware short-circuits under testing
        // (runningUnitTests), so the enforcement itself is asserted structurally:
        // the route lives in the web group whose CSRF middleware is present
        // (Laravel 13 renamed ValidateCsrfToken to PreventRequestForgery and
        // ships the old name only as a deprecated subclass)
        $route = app('router')->getRoutes()->getByName('ads.phone');
        $middleware = (array) $route->gatherMiddleware();
        $this->assertContains('throttle:phone-reveal', $middleware);
        $this->assertContains('Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery', app(Router::class)->getMiddlewareGroups()['web']);
    }

    #[Test]
    public function n_t19_the_stats_tables_hold_no_ip_ua_or_raw_phone(): void
    {
        $statColumns = Schema::getColumnListing('ad_daily_stats');
        $dedupeColumns = Schema::getColumnListing('ad_stat_dedupe');

        foreach (array_merge($statColumns, $dedupeColumns) as $column) {
            $this->assertDoesNotMatchRegularExpression('/ip|user_agent|ua_|phone_number|visitor_raw/i', $column);
        }
        $this->assertContains('visitor_hash', $dedupeColumns);
    }

    #[Test]
    public function n_t20_the_visitor_hash_rotates_with_the_tehran_day(): void
    {
        $request = request()->merge([])->create('/e', 'POST');
        $request->server->set('REMOTE_ADDR', '198.51.100.7');
        $request->headers->set('User-Agent', 'Mozilla/5.0 (test browser)');

        $today = VisitorHash::from($request);
        Carbon::setTestNow(now()->addDay());
        $tomorrow = VisitorHash::from($request);

        $this->assertNotSame($today, $tomorrow);
        $this->assertSame(16, strlen($today));
    }

    #[Test]
    public function n_t21_the_purge_job_cleans_dedupe_only(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000618]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        // age the dedupe row past the retention window
        DB::table('ad_stat_dedupe')->update(['created_at' => now('UTC')->subHours(60)]);

        $this->artisan('stats:purge-dedupe')->assertExitCode(0);

        $this->assertSame(0, (int) DB::table('ad_stat_dedupe')->count());
        $this->assertSame(1, (int) DB::table('ad_daily_stats')->sum('impressions')); // untouched
    }

    #[Test]
    public function n_t22_no_audit_event_is_logged_for_counting(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000619]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->logoutUser();
        $this->beacon('view', [$ad->id]);

        $events = DB::table('audit_logs')->pluck('event_type')->all();
        $this->assertSame([], array_values(array_filter($events, static fn (string $e): bool => str_contains($e, 'impres') || str_contains($e, 'beacon'))));
    }

    #[Test]
    public function n_t23_the_owner_sees_the_three_cards_and_the_7day_chart(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000620]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->logoutUser();
        $this->beacon('view', [$ad->id]);
        $this->actingAs($this->user);

        $page = $this->get('/panel/ads/'.$ad->id.'/stats');
        $page->assertOk();
        $this->assertStringContainsString('نمایش در نتایج', $page->getContent());
        $this->assertStringContainsString('بازدید آگهی', $page->getContent());
        $this->assertStringContainsString('مشاهده شماره', $page->getContent());
        $this->assertStringContainsString('آمار تقریبی است', $page->getContent());
        // US-N-01: the four period options
        foreach (['period=today', 'period=7', 'period=30', 'period=all'] as $option) {
            $this->assertStringContainsString($option, $page->getContent());
        }
    }

    #[Test]
    public function n_t23b_the_today_and_since_publication_periods_render(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000633]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->actingAs($this->user);

        $today = $this->get('/panel/ads/'.$ad->id.'/stats?period=today');
        $today->assertOk();
        $this->assertStringContainsString('نمایش در نتایج', $today->getContent());
        $all = $this->get('/panel/ads/'.$ad->id.'/stats?period=all');
        $all->assertOk();
        $this->assertStringContainsString('از زمان انتشار', $all->getContent());
        $invalid = $this->get('/panel/ads/'.$ad->id.'/stats?period=bogus');
        $invalid->assertOk(); // falls back to the 7-day default
    }

    #[Test]
    public function n_t23c_a_never_published_ad_says_it_has_no_stats_yet(): void
    {
        $ad = $this->draftAd($this->user);
        $this->actingAs($this->user);

        $page = $this->get('/panel/ads/'.$ad->id.'/stats');
        $page->assertOk();
        $this->assertStringContainsString('هنوز منتشر نشده است', $page->getContent());
    }

    #[Test]
    public function n_t07b_the_privacy_policy_discloses_anonymous_counting(): void
    {
        // US-N-07: the privacy policy carries the explicit anonymous-counting sentence.
        // The identity fixtures pre-seed their own guide version, so a fresh-install
        // run of the seeder is reproduced here: clear the privacy rows first.
        DB::table('terms_acceptances')->whereIn('terms_document_id', fn ($q) => $q->select('id')->from('terms_documents')->where('type', 'privacy'))->delete();
        DB::table('terms_documents')->where('type', 'privacy')->delete();
        $this->artisan('db:seed', ['--class' => 'TermsSeeder'])->assertExitCode(0);
        $body = (string) DB::table('terms_documents')->where('type', 'privacy')->latest('id')->value('body');
        $this->assertStringContainsString('ناشناس', $body);
        $this->assertStringContainsString('بدون کوکی', $body);
    }

    #[Test]
    public function n_t24_a_foreign_users_stats_are_404(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000621]);
        $this->actingAs($this->makeUser());

        $this->get('/panel/ads/'.$ad->id.'/stats')->assertNotFound();
    }

    #[Test]
    public function n_t25_zero_denominator_renders_a_dash_not_an_error(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000622]);
        $this->actingAs($this->user);

        $page = $this->get('/panel/ads/'.$ad->id.'/stats');
        $page->assertOk();
        $this->assertStringContainsString('—', $page->getContent());
    }

    #[Test]
    public function n_t26_the_admin_stats_block_is_permission_gated(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000623]);
        $admin = $this->makeConfirmedAdmin(['name' => 'مدیر آگهی']);
        $roleId = (int) DB::table('admin_roles')->where('name', 'ad_manager')->value('id');
        DB::table('admin_role_assignments')->insert(['admin_id' => (int) $admin->id, 'role_id' => $roleId, 'created_at' => now('UTC')]);
        $sid = $this->loginSession($admin);

        $page = $this->withCookie(AdminAuth::COOKIE, $sid)
            ->get('/admin/ads/'.$ad->id);
        $page->assertOk();
        $this->assertStringContainsString('آمار (تقریبی)', $page->getContent());
    }

    #[Test]
    public function n_t27_the_public_resource_carries_no_stats_field(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000624]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->logoutUser();
        $this->beacon('view', [$ad->id]);

        $resource = AdPublicResource::from(Ad::query()->findOrFail($ad->id));
        foreach (['impressions', 'views', 'phone_reveals', 'stats'] as $key) {
            $this->assertArrayNotHasKey($key, $resource);
        }
    }

    #[Test]
    public function n_t28_the_ad_purge_removes_the_stats_through_the_contract(): void
    {
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000625]);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->assertSame(1, (int) DB::table('ad_daily_stats')->count());

        // E-T42 eligibility: expired + past the 24-month anchor, no legal hold
        DB::table('ads')->where('id', $ad->id)->update([
            'status' => 'expired',
            'retention_anchor_at' => now('UTC')->subMonths(25),
        ]);
        AdPurger::purge($ad->id);

        $this->assertSame(0, (int) DB::table('ad_daily_stats')->where('ad_id', $ad->id)->count());
        $this->assertSame(0, (int) DB::table('ad_stat_dedupe')->where('ad_id', $ad->id)->count());
    }

    #[Test]
    public function n_t29_the_ranking_side_never_reads_the_stats_tables(): void
    {
        // N §10: the rank ordering (the Ads module) must not touch N's tables
        foreach (glob(app_path('Modules/Ads/Support/*.php')) as $file) {
            $code = (string) file_get_contents($file);
            $this->assertStringNotContainsString('ad_daily_stats', $code, basename($file));
            $this->assertStringNotContainsString('ad_stat_dedupe', $code, basename($file));
        }
    }

    #[Test]
    public function j_t18_the_showroom_totals_equal_the_sum_of_the_own_ads(): void
    {
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();
        $this->actingAs($this->user);
        app(SubscriptionService::class)->ensureTrial($this->user);
        $ids = [];
        foreach (range(0, 2) as $i) {
            $ad = $this->activeAd();
            DB::table('ads')->where('id', $ad->id)->update(['price' => 450000626 + $i]);
            $ids[] = (int) $ad->id;
        }
        $this->logoutUser();
        $this->beacon('imp', $ids);
        $this->logoutUser();
        $this->beacon('view', [$ids[0]]);

        $this->actingAs($this->user);
        $page = $this->get('/showroom/stats');
        $page->assertOk();
        $content = $page->getContent();
        // the page totals come from the SAME query — assert the rendered Persian sums
        $expected = DB::table('ad_daily_stats')->whereIn('ad_id', $ids)->sum('impressions');
        $this->assertStringContainsString(FaDigits::plain((string) $expected), $content);

        // a foreign ad gets counted but its numbers never appear in my page
        $foreignOwner = $this->makeUser();
        $foreign = $this->activeAd(2, $foreignOwner);
        DB::table('ads')->where('id', $foreign->id)->update(['price' => 450000630, 'title' => 'بیگانه-ذخیره-۹۹۹']);
        $this->logoutUser();
        $this->beacon('imp', [(int) $foreign->id]);
        $this->actingAs($this->user);
        $page2 = $this->get('/showroom/stats');
        $page2->assertOk();
        $this->assertStringNotContainsString('بیگانه-ذخیره-۹۹۹', $page2->getContent());
        $foreignTotals = AdStatsQuery::totalsForUser((int) $foreignOwner->id, 7);
        $this->assertSame((int) DB::table('ad_daily_stats')->where('ad_id', (int) $foreign->id)->sum('impressions'), $foreignTotals['impressions']);
    }

    #[Test]
    public function j_t19_the_csv_export_is_capped_formula_safe_and_visitorless(): void
    {
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();
        $this->actingAs($this->user);
        app(SubscriptionService::class)->ensureTrial($this->user);
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000631, 'title' => '=SUM(A1:A9) خطر']);
        $this->logoutUser();
        $this->beacon('imp', [$ad->id]);
        $this->actingAs($this->user);

        $response = $this->get('/showroom/stats/export');
        $response->assertOk();
        $body = (string) $response->streamedContent();

        $this->assertStringContainsString('ad_id,title,date,impressions,views,phone_reveals', $body);
        $this->assertStringContainsString("'=SUM(A1:A9)", $body); // the formula neutralized
        $this->assertStringNotContainsString('visitor_hash', $body);
        $this->assertStringNotContainsString('visitor', $body);
    }

    // ---- helpers over schema reflection (the schema() facade is verbose in tests) ----

    protected function forceSetting(string $key, mixed $value): void
    {
        $exists = DB::table('settings')->where('key', $key)->exists();
        if ($exists) {
            DB::table('settings')->where('key', $key)->update(['value' => json_encode($value)]);
        } else {
            DB::table('settings')->insert(['key' => $key, 'value' => json_encode($value), 'updated_at' => now()->utc()]);
        }
        Cache::forget(Settings::CACHE_KEY);
    }
}
