<?php

namespace Tests\Feature\Panels;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdValidator;
use App\Modules\Identity\Support\UserMessageService;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Ads\AdImageTestCase;

/**
 * Module J §3 — the personal panel. The «آگهی‌های من» list is TABBED by
 * status: pending is READ-ONLY (J-T05), the four inactive states live in
 * the archive tab as LIST-ONLY rows (J-T06), archive rows older than the
 * retention window stay in the DB but never render (J-T07), a rejected
 * card shows only the PUBLIC reason (J-T08), editing an active ad warns
 * about leaving the display and lands it back in pending (J-T09), and
 * the support-message inbox shows admin messages with an unread counter
 * — never internal notes (J-T10).
 */
final class PersonalPanelTest extends AdImageTestCase
{
    #[Test]
    public function j_t05_the_pending_ad_is_read_only_in_its_tab(): void
    {
        $this->actingAs($this->user);
        $pending = $this->activeAd();
        DB::table('ads')->where('id', $pending->id)->update(['status' => Ad::STATUS_PENDING_REVIEW]);

        $html = $this->get('/panel/ads?tab=pending')->assertOk()->getContent();
        $this->assertStringContainsString((string) $pending->title, $html);
        $this->assertStringContainsString('در انتظار تأیید', $html);
        $this->assertStringContainsString('حذف', $html);
        $this->assertStringNotContainsString('/edit', $html); // no edit link on a read-only card

        $this->put("/panel/ads/{$pending->id}", [])->assertStatus(403); // §11.4 write routes
        $this->get("/panel/ads/{$pending->id}/edit")->assertRedirect(); // read-only preview instead
    }

    #[Test]
    public function j_t06_archive_states_are_list_only(): void
    {
        $this->actingAs($this->user);
        $expired = $this->activeAd();
        DB::table('ads')->where('id', $expired->id)->update([
            'status' => Ad::STATUS_EXPIRED,
            'ended_at' => now()->utc(),
            'retention_anchor_at' => now()->utc(),
        ]);
        $sold = $this->activeAd();
        $this->post("/panel/ads/{$sold->id}/mark-sold")->assertRedirect();
        $suspended = $this->activeAd();
        DB::table('ads')->where('id', $suspended->id)->update([
            'status' => Ad::STATUS_SUSPENDED,
            'reject_reason_public' => 'تعلیق موقت',
            'ended_at' => now()->utc(),
            'retention_anchor_at' => now()->utc(),
        ]);

        $html = $this->get('/panel/ads?tab=archive')->assertOk()->getContent();
        $this->assertStringContainsString((string) $expired->title, $html);
        $this->assertStringContainsString((string) $sold->title, $html);
        $this->assertStringContainsString((string) $suspended->title, $html);
        $this->assertStringContainsString('ثبت آگهی مشابه', $html);
        $this->assertStringContainsString('تمدید', $html); // the expired ad may renew
        $this->assertStringNotContainsString('/edit', $html); // list-only: no detail, no edit
    }

    #[Test]
    public function j_t07_archive_rows_past_the_retention_window_are_hidden(): void
    {
        $this->actingAs($this->user);
        $old = $this->activeAd();
        DB::table('ads')->where('id', $old->id)->update([
            'status' => Ad::STATUS_EXPIRED,
            'retention_anchor_at' => now()->utc()->subMonths(7), // older than 6 months
            'ended_at' => now()->utc()->subMonths(7),
        ]);

        $this->get('/panel/ads?tab=archive')->assertOk()->assertDontSee((string) $old->title);
        $this->assertNotNull(DB::table('ads')->find($old->id)); // still IN THE DATABASE
    }

    #[Test]
    public function j_t08_the_rejected_card_shows_only_the_public_reason(): void
    {
        $this->actingAs($this->user);
        $rejected = $this->activeAd();
        DB::table('ads')->where('id', $rejected->id)->update([
            'status' => Ad::STATUS_REJECTED,
            'reject_reason_public' => 'تصاویر واضح نیستند',
            'reject_reason_internal' => 'محتوای داخلی محرمانه',
        ]);

        $html = $this->get('/panel/ads?tab=rejected')->assertOk()->getContent();
        $this->assertStringContainsString('تصاویر واضح نیستند', $html);
        $this->assertStringContainsString('ویرایش و ارسال مجدد', $html);
        $this->assertStringNotContainsString('محتوای داخلی محرمانه', $html);
    }

    #[Test]
    public function j_t09_editing_an_active_ad_warns_then_lands_in_pending(): void
    {
        $this->actingAs($this->user);
        $ad = $this->activeAd();

        $this->get("/panel/ads/{$ad->id}/edit")->assertOk()
            ->assertSee('از نمایش خارج می‌شود'); // the J §3.1 warning, before saving

        $this->put("/panel/ads/{$ad->id}", array_merge($ad->only(AdValidator::fields()), [
            'row_version' => $ad->row_version,
            'description' => ((string) $ad->description).' به‌روزرسانی شد.',
        ]))->assertRedirect();

        $this->assertSame(Ad::STATUS_PENDING_REVIEW, (string) $ad->fresh()->status);
        $this->get('/panel/ads?tab=pending')->assertOk()->assertSee((string) $ad->title);
    }

    #[Test]
    public function j_t10_duplicate_makes_an_unlocked_draft_copy(): void
    {
        $this->actingAs($this->user);
        $source = $this->activeAd();
        $sourceData = $source->only(AdValidator::fields());

        // duplicate exists ONLY from an inactive ad (E §13.1)
        $this->post("/panel/ads/{$source->id}/duplicate")->assertStatus(403);

        DB::table('ads')->where('id', $source->id)->update([
            'status' => Ad::STATUS_EXPIRED,
            'ended_at' => now()->utc(),
            'retention_anchor_at' => now()->utc(),
        ]);

        $response = $this->post("/panel/ads/{$source->id}/duplicate");
        $response->assertRedirect();
        $newId = (int) preg_replace('/\D/', '', (string) $response->headers->get('Location'));
        $copy = Ad::query()->findOrFail($newId);

        $this->assertSame(Ad::STATUS_DRAFT, (string) $copy->status);
        $this->assertSame((int) $source->user_id, (int) $copy->user_id);
        $this->assertNull($copy->slug); // generated at first submit again
        $this->assertSame(0, $copy->images()->count()); // images are NOT copied
        foreach (['brand_id', 'model_id', 'year', 'condition', 'city_id', 'price', 'description'] as $field) {
            $this->assertSame($sourceData[$field], $copy->{$field}, "copied: $field");
        }
    }

    #[Test]
    public function j_t11_the_inbox_shows_support_messages_with_an_unread_counter(): void
    {
        $this->actingAs($this->user);
        $ad = $this->activeAd();
        UserMessageService::send((int) $this->user->id, null, (int) $ad->id, 'پیام پشتیبانی', 'آگهی شما بررسی شد');
        UserMessageService::send((int) $this->user->id, null, null, 'خوش آمدید', 'به دیوار خودرو خوش آمدید');

        $inbox = $this->get('/panel/messages')->assertOk();
        $this->assertStringContainsString('آگهی شما بررسی شد', $inbox->getContent());
        $this->assertStringContainsString('ارسال‌شده توسط پشتیبانی', $inbox->getContent());
        $this->assertStringContainsString('2', $inbox->getContent()); // the unread badge

        // read on view: the counter drops to zero afterwards
        $this->get('/panel/messages')->assertOk()->assertDontSee('>2<');

        // the per-ad filter keeps only that ad's message
        $filtered = $this->get("/panel/messages?ad={$ad->id}")->assertOk()->getContent();
        $this->assertStringContainsString('آگهی شما بررسی شد', $filtered);
        $this->assertStringNotContainsString('به دیوار خودرو خوش آمدید', $filtered);
    }
}
