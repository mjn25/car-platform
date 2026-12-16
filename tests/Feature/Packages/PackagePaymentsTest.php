<?php

namespace Tests\Feature\Packages;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\HomeCards\CardRegistry;
use App\Modules\Admin\Support\Totp;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdPublicResource;
use App\Modules\Ads\Support\AdService;
use App\Modules\Ads\Support\AdSubmitException;
use App\Modules\Core\Support\Audit\AuditQuery;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Packages\Support\CreditService;
use App\Modules\Packages\Support\EntitlementService;
use App\Modules\Packages\Support\OrderQuery;
use App\Modules\Packages\Support\OrderService;
use App\Modules\Packages\Support\RefundService;
use App\Modules\Packages\Support\SubscriptionService;
use App\Modules\Packages\Support\VerifyService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module M, part 2 — orders, the (fake) gateway verify, entitlements, the
 * subscription lifecycle, the credit ledger and the money admin. Payments
 * are switched ON per test via the settings; the fake gateway's outcome is
 * staged through config. Card data never exists anywhere (M-T10); the
 * stored amounts stay toman (M-T11); the price always comes from the
 * catalog (M-T01/T02).
 */
final class PackagePaymentsTest extends AdImageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user);
        Cache::forget(CardRegistry::CACHE_KEY); // the 60s card cache would hide M-T26 events
    }

    protected function enablePayments(): void
    {
        // the settings write path demands an owner + second confirm; in tests
        // the value is forced through the table (the registry cast still applies)
        $this->forceSetting('payments.enabled', true);
    }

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

    protected function payForAd(object $ad, string $planCode = 'plus'): string
    {
        // direct order through the service (the HTTP path is covered separately)
        $order = app(OrderService::class)->createAdPackOrder(
            $this->user, $ad, $planCode, 'k-'.$ad->id.'-'.$planCode
        );
        app(OrderService::class)->sendToGateway($order);
        $payment = DB::table('payments')->where('order_id', (int) $order->id)->first();

        return (string) $payment->authority;
    }

    #[Test]
    public function m_t02_a_tampered_amount_from_the_browser_is_ignored(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000001]); // vary the twin rule
        DB::table('brand_tier_map')->insert(['brand_id' => (int) $ad->brand_id, 'tier_id' => 2]); // the doc's base tier

        $this->post("/panel/ads/{$ad->id}/upgrade", [
            'plan' => 'std', 'total_toman' => '1000', 'idempotency_key' => 'tamper-1',
        ])->assertRedirect(); // the fake gateway's redirect URL (its query varies)

        $order = DB::table('orders')->where('idempotency_key', 'tamper-1')->first();
        $this->assertNotNull($order);
        $this->assertSame(829000, (int) $order->total_toman); // the catalog price, VAT 0
    }

    #[Test]
    public function m_t03_with_payments_disabled_nothing_is_created(): void
    {
        $ad = $this->activeAd();
        $this->post("/panel/ads/{$ad->id}/upgrade", ['plan' => 'std'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, (int) DB::table('orders')->count());
        $this->assertSame(0, (int) DB::table('payments')->count());
    }

    #[Test]
    public function m_t01_the_price_is_copied_at_order_time_and_stays(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000002]);
        DB::table('brand_tier_map')->insert(['brand_id' => (int) $ad->brand_id, 'tier_id' => 2]);
        $order = app(OrderService::class)->createAdPackOrder($this->user, $ad, 'std', 'copy-1');

        DB::table('plan_prices')->where('plan_id', 1)->update(['amount_toman' => 999999999]);

        $item = DB::table('order_items')->where('order_id', (int) $order->id)->first();
        $this->assertSame(829000, (int) $item->unit_price_toman);
        $this->assertSame(829000, (int) DB::table('orders')->where('id', (int) $order->id)->value('total_toman'));
    }

    #[Test]
    public function m_t04_the_same_idempotency_key_yields_one_order(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000003]);

        app(OrderService::class)->createAdPackOrder($this->user, $ad, 'std', 'same-key');
        app(OrderService::class)->createAdPackOrder($this->user, $ad, 'std', 'same-key');

        $this->assertSame(1, (int) DB::table('orders')->where('idempotency_key', 'same-key')->count());
    }

    #[Test]
    public function m_t05_an_unmapped_brand_sells_at_the_default_tier(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd(); // no brand_tier_map row → tier_1
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000004]);

        $order = app(OrderService::class)->createAdPackOrder($this->user, $ad, 'std', 'tier-1');
        $item = DB::table('order_items')->where('order_id', (int) $order->id)->first();

        $this->assertSame(1, (int) $item->tier_id);
        $this->assertSame((int) round(829000 * 0.8, -2), (int) $item->unit_price_toman);
    }

    #[Test]
    public function m_t06_a_verified_callback_pays_and_grants_in_one_transaction(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'plus');

        $result = app(VerifyService::class)->handleCallback('fake', $authority);

        $this->assertSame('paid', $result['status']);
        $orderId = (int) $result['order_id'];
        $this->assertSame('paid', (string) DB::table('orders')->where('id', $orderId)->value('status'));
        $this->assertSame('verified', (string) DB::table('payments')->where('order_id', $orderId)->value('status'));
        $kinds = DB::table('ad_entitlements')->where('source_order_id', $orderId)->pluck('kind')->all();
        $this->assertSame(['green_badge', 'auto_bump', 'related'], $kinds); // plus = 3 features
        $this->assertSame(1, (int) DB::table('invoices')->where('order_id', $orderId)->count());
        $this->assertSame(1, AuditQuery::countByEvents(['order.paid']));
    }

    #[Test]
    public function m_t07_an_amount_mismatch_fails_loudly_without_entitlements(): void
    {
        config(['packages.fake_gateway.outcome' => 'mismatch']);
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'std');

        $result = app(VerifyService::class)->handleCallback('fake', $authority);

        $this->assertSame('mismatch', $result['status']);
        $this->assertSame('failed', (string) DB::table('orders')->where('id', (int) $result['order_id'])->value('status'));
        $this->assertSame(0, (int) DB::table('ad_entitlements')->where('source_order_id', (int) $result['order_id'])->count());
        $this->assertSame(1, AuditQuery::countByEvents(['payment.verify_mismatch']));
    }

    #[Test]
    public function m_t08_a_replayed_callback_builds_nothing_twice(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'plus');
        $verify = app(VerifyService::class);

        $verify->handleCallback('fake', $authority);
        $verify->handleCallback('fake', $authority); // refresh / double-fire

        $orderId = (int) DB::table('payments')->where('authority', $authority)->value('order_id');
        $this->assertSame(1, (int) DB::table('invoices')->where('order_id', $orderId)->count());
        $this->assertSame(3, (int) DB::table('ad_entitlements')->where('source_order_id', $orderId)->count());
    }

    #[Test]
    public function m_t09_reconcile_completes_a_missed_payment(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'std');
        // the connection died after the pay: backdate the order past the window
        DB::table('orders')->where('id', (int) DB::table('payments')->where('authority', $authority)->value('order_id'))
            ->update(['created_at' => now()->utc()->subMinutes(30)]);

        $this->artisan('payments:reconcile')->assertExitCode(0);

        $order = DB::table('orders')->where('id', (int) DB::table('payments')->where('authority', $authority)->value('order_id'))->first();
        $this->assertSame('paid', (string) $order->status);
        $this->assertSame(1, (int) DB::table('invoices')->where('order_id', (int) $order->id)->count());
    }

    #[Test]
    public function m_t10_no_card_data_exists_anywhere(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'std');
        app(VerifyService::class)->handleCallback('fake', $authority);

        foreach (DB::table('payments')->get() as $row) {
            $blob = json_encode($row, JSON_UNESCAPED_UNICODE);
            $this->assertDoesNotMatchRegularExpression('/card|cvv|pan/i', (string) $blob);
            $this->assertDoesNotMatchRegularExpression('/\b\d{16}\b/', (string) $blob);
        }
    }

    #[Test]
    public function m_t11_stored_amounts_stay_toman(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'std');
        app(VerifyService::class)->handleCallback('fake', $authority);

        $order = DB::table('orders')->where('idempotency_key', 'like', 'k-%')->orderByDesc('id')->first();
        $payment = DB::table('payments')->where('order_id', (int) $order->id)->first();
        $this->assertSame((int) $order->total_toman, (int) $payment->amount_toman); // toman, not rial
        $this->assertSame('IRT', (string) $order->currency);
    }

    #[Test]
    public function m_t12_pack_for_pending_ad_starts_scheduled_then_activates(): void
    {
        $this->enablePayments();
        $ad = $this->draftAd($this->user);
        DB::table('ads')->where('id', $ad->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'plus'); // plus carries real features

        app(VerifyService::class)->handleCallback('fake', $authority);

        $this->assertSame('scheduled', (string) DB::table('ad_entitlements')->where('ad_id', $ad->id)->value('status'));

        DB::table('ads')->where('id', $ad->id)->update(['status' => 'active', 'first_published_at' => now()->utc()]);
        $this->artisan('entitlements:tick')->assertExitCode(0);
        $this->assertSame('active', (string) DB::table('ad_entitlements')->where('ad_id', $ad->id)->value('status'));
    }

    #[Test]
    public function m_t13_entitlements_end_with_the_ad(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'plus');
        app(VerifyService::class)->handleCallback('fake', $authority);
        $this->assertSame('active', (string) DB::table('ad_entitlements')->where('ad_id', $ad->id)->value('status'));

        DB::table('ads')->where('id', $ad->id)->update(['status' => 'expired']); // death of the ad
        $this->artisan('entitlements:tick')->assertExitCode(0);
        $this->assertSame('ended', (string) DB::table('ad_entitlements')->where('ad_id', $ad->id)->value('status'));
    }

    #[Test]
    public function m_t14_auto_bump_is_idempotent_per_tehran_day_and_free(): void
    {
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'plus'); // auto_bump on plus
        app(VerifyService::class)->handleCallback('fake', $authority);
        $balanceBefore = CreditService::balance((int) $this->user->id);
        // the command only fires at features.auto_bump_hour (Tehran) — pin it to now
        $this->forceSetting('features.auto_bump_hour', (int) now('Asia/Tehran')->format('G'));

        $this->artisan('ads:auto-bump')->assertExitCode(0);
        $this->artisan('ads:auto-bump')->assertExitCode(0); // the same day again

        $this->assertSame(1, (int) DB::table('ad_bumps')->where('ad_id', $ad->id)->count());
        $this->assertSame($balanceBefore, CreditService::balance((int) $this->user->id)); // no credit spent
        $this->assertNotNull(DB::table('ads')->where('id', $ad->id)->value('bumped_at'));
    }

    #[Test]
    public function m_t15_pins_over_the_cap_stay_queued(): void
    {
        $this->enablePayments();
        $ads = [];
        for ($i = 0; $i < 3; $i++) {
            $ad = $this->activeAd();
            DB::table('ads')->where('id', $ad->id)->update(['price' => 450000100 + $i]);
            $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'turbo');
            app(VerifyService::class)->handleCallback('fake', $authority);
            $ads[] = $ad->id;
        }
        // the cap default is already 3 (§12)

        // the 4th pin on the same model list must queue
        $ad4 = $this->activeAd();
        DB::table('ads')->where('id', $ad4->id)->update(['price' => 450000200]);
        app(EntitlementService::class)->grantFromSnapshot((int) $ad4->id, 0, ['pin' => ['enabled' => true], 'pin_hours' => ['hours' => 24]]);

        $statuses = DB::table('ad_entitlements')->where('kind', 'pin')->whereIn('ad_id', array_merge($ads, [(int) $ad4->id]))
            ->orderBy('id')->pluck('status')->all();
        $this->assertSame(['active', 'active', 'active', 'scheduled'], $statuses);
    }

    #[Test]
    public function m_t16_sms_notify_stays_silent_while_disabled(): void
    {
        $this->enablePayments();
        $this->assertFalse((bool) Settings::get('features.sms_notify_enabled'));
        $ad = $this->activeAd();

        app(EntitlementService::class)->grantFromSnapshot((int) $ad->id, 0, ['sms_notify' => ['count' => 100]]);

        $this->assertSame('sms_notify', (string) DB::table('ad_entitlements')->where('ad_id', $ad->id)->value('kind'));
        // the SMS sender is feature-gated: nothing to assert beyond no-send —
        // module S's sender arrives with P2 and re-checks the flag itself
        $this->assertSame(0, (int) DB::table('user_messages')->where('subject', 'sms')->count());
    }

    #[Test]
    public function m_t17_the_public_surface_exposes_badges_and_pinned_only(): void
    {
        $ad = $this->activeAd();
        $resource = AdPublicResource::from(Ad::query()->findOrFail($ad->id));

        $this->assertSame([], $resource['badges']);
        $this->assertFalse($resource['pinned']);
        $this->assertArrayNotHasKey('orders', $resource);
        $this->assertArrayNotHasKey('package_price', $resource);

        DB::table('ad_entitlements')->insert([
            'ad_id' => (int) $ad->id, 'kind' => 'green_badge', 'params' => '{"enabled":true}',
            'starts_at' => now()->utc()->subHour(), 'ends_at' => now()->utc()->addDays(30),
            'status' => 'active', 'source_order_id' => null, 'granted_by_admin_id' => null,
        ]);
        $resource = AdPublicResource::from(Ad::query()->findOrFail($ad->id));
        $this->assertSame(['green'], $resource['badges']);
    }

    #[Test]
    public function m_t19_plan_end_demotes_the_oldest_ads_with_an_inbox_message(): void
    {
        $this->forceSetting('billing.grace_days', 0);
        $user = $this->user;
        DB::table('users')->where('id', $user->id)->update(['type' => 'showroom']);
        $user->refresh();
        $this->actingAs($user);
        app(SubscriptionService::class)->ensureTrial($user);
        // shrink the trial's ceiling so 1 of the 3 actives is over it
        DB::table('plan_features')->where('plan_id', 4)->where('feature_key', 'max_active_ads')->update(['value' => '{"count":2}']);

        $ads = [];
        for ($i = 0; $i < 3; $i++) {
            $ad = $this->activeAd();
            DB::table('ads')->where('id', $ad->id)->update([
                'price' => 450000300 + $i,
                'first_published_at' => now()->utc()->subMinutes(30 - $i * 10), // stagger for the oldest-first rule
            ]);
            $ads[] = $ad;
        }
        // end the subscription now (no grace)
        DB::table('subscriptions')->where('user_id', $user->id)->update(['ends_at' => now()->utc()->subHour()]);

        $this->artisan('subscriptions:tick')->assertExitCode(0);

        $this->assertSame('ended', (string) DB::table('subscriptions')->where('user_id', $user->id)->value('status'));
        $expired = DB::table('ads')->where('user_id', $user->id)->where('status', 'expired')->get();
        $this->assertCount(1, $expired);
        $this->assertSame('PLAN_ENDED', (string) DB::table('ad_status_history')
            ->where('ad_id', (int) $expired[0]->id)->orderByDesc('id')->value('rule_code'));
        $this->assertSame((int) $ads[0]->id, (int) $expired[0]->id); // the OLDEST published
        $this->assertSame(1, (int) DB::table('user_messages')->where('user_id', $user->id)->count());
    }

    #[Test]
    public function m_t22_a_showroom_bump_spends_credit_and_refuses_without_it(): void
    {
        DB::table('users')->where('id', $this->user->id)->update(['type' => 'showroom']);
        $this->user->refresh();
        $ad = $this->activeAd();
        DB::table('ads')->where('id', $ad->id)->update(['price' => 450000400]);

        app(SubscriptionService::class)->ensureTrial($this->user);
        $this->assertSame(100, CreditService::balance((int) $this->user->id));

        AdService::bump(Ad::query()->findOrFail($ad->id), (int) $this->user->id);
        $this->assertSame(99, CreditService::balance((int) $this->user->id));

        // drain the ledger → the next bump refuses with the clear message.
        // delete() not truncate(): TRUNCATE is an implicit commit on MySQL and
        // would break the harness transaction's savepoints (US-UPG-02)
        DB::table('credit_ledger')->delete();
        $this->expectException(AdSubmitException::class);
        AdService::bump(Ad::query()->findOrFail($ad->id), (int) $this->user->id);
    }

    #[Test]
    public function m_t23_admin_grant_needs_a_reason_and_logs_critically(): void
    {
        $admin = Admin::create([
            'name' => 'ادمین مالی', 'email' => 'money-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026', 'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now(),
        ])->fresh();
        $ad = $this->activeAd();

        // no reason → rejected (M-T23)
        try {
            app(EntitlementService::class)->grantAsAdmin(Ad::query()->findOrFail($ad->id), 'green_badge', $admin, '   ');
            $this->fail('a blank reason must be rejected');
        } catch (HttpResponseException|HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $id = app(EntitlementService::class)->grantAsAdmin(Ad::query()->findOrFail($ad->id), 'green_badge', $admin, 'آزمون تبلیغاتی صاحب پلتفرم');
        $this->assertSame(1, AuditQuery::countByEvents(['entitlement.granted_by_admin']));
        $this->assertSame('green_badge', (string) DB::table('ad_entitlements')->where('id', $id)->value('kind'));
        $this->assertSame((int) $admin->id, (int) DB::table('ad_entitlements')->where('id', $id)->value('granted_by_admin_id'));
    }

    #[Test]
    public function m_t24_manual_refund_needs_reauth_and_ends_entitlements(): void
    {
        $admin = Admin::create([
            'name' => 'مالک', 'email' => 'owner-'.bin2hex(random_bytes(4)).'@example.com',
            'password' => 'Correct!Pass2026', 'status' => Admin::STATUS_ACTIVE,
            'two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now(),
        ])->fresh();
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'plus');
        app(VerifyService::class)->handleCallback('fake', $authority);
        $orderId = (int) DB::table('payments')->where('authority', $authority)->value('order_id');

        app(RefundService::class)->markRefunded($orderId, $admin, 'درخواست کاربر پس از انصراف');

        $this->assertSame('refunded', (string) DB::table('orders')->where('id', $orderId)->value('status'));
        $this->assertSame(3, (int) DB::table('ad_entitlements')->where('source_order_id', $orderId)->count());
        $this->assertSame('ended', (string) DB::table('ad_entitlements')->where('source_order_id', $orderId)->orderBy('id')->value('status'));
        $this->assertSame(1, AuditQuery::countByEvents(['refund.marked']));
    }

    #[Test]
    public function m_t25_orders_lists_only_the_viewers_own_rows(): void
    {
        $this->enablePayments();
        $mine = $this->activeAd();
        DB::table('ads')->where('id', $mine->id)->update(['price' => 450000500]);
        app(OrderService::class)->createAdPackOrder($this->user, $mine, 'std', 'mine-1');

        $other = $this->makeUser();
        $otherAd = $this->draftAd($other);
        DB::table('ads')->where('id', $otherAd->id)->update(['price' => 450000501]);
        app(OrderService::class)->createAdPackOrder($other, $otherAd, 'std', 'theirs-1');

        $ids = array_map(static fn ($o) => (int) $o->id, OrderQuery::forUser($this->user));
        $this->assertNotEmpty($ids);
        foreach (DB::table('orders')->where('user_id', (int) $other->id)->pluck('id') as $foreign) {
            $this->assertNotContains((int) $foreign, $ids);
        }
    }

    #[Test]
    public function m_t26_the_verify_mismatch_lands_in_the_c_security_card(): void
    {
        config(['packages.fake_gateway.outcome' => 'mismatch']);
        $this->enablePayments();
        $ad = $this->activeAd();
        $authority = $this->payForAd((object) ['id' => $ad->id, 'brand_id' => $ad->brand_id], 'std');
        app(VerifyService::class)->handleCallback('fake', $authority);
        Cache::forget(CardRegistry::CACHE_KEY);

        $cards = CardRegistry::data();
        $this->assertGreaterThanOrEqual(1, AuditQuery::countByEvents(['payment.verify_mismatch']));
        $this->assertArrayHasKey('security_events_24h', $cards);
        $this->assertGreaterThanOrEqual(1, $cards['security_events_24h']);
    }
}
