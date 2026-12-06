<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdHistoryQuery;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;

/**
 * E §11.2 — US-E-16/E-21: the read contract for the owner's "my ads"
 * history (module J renders it). The CURRENT states (active, pending,
 * draft, rejected) are always visible; the INACTIVE ones only while
 * retention_anchor_at is inside retention.user_view_months; deleted rows
 * are visible through withTrashed; an old-but-archived row stays in the
 * database yet disappears from the panel (E-T41).
 */
final class AdHistoryQueryTest extends AdImageTestCase
{
    #[Test]
    public function e_t41_the_history_window_keeps_the_current_states_and_hides_old_archives(): void
    {
        $active = $this->activeAd(2);

        $soldRecent = $this->activeAd(2);
        AdStateMachine::transitionAndNotify($soldRecent->fresh(), Ad::STATUS_SOLD, 'user', $this->user->id);
        DB::table('ads')->where('id', $soldRecent->id)->update([
            'retention_anchor_at' => TehranClock::now()->utc()->subMonths(5),
        ]);

        $soldOld = $this->activeAd(2);
        AdStateMachine::transitionAndNotify($soldOld->fresh(), Ad::STATUS_SOLD, 'user', $this->user->id);
        DB::table('ads')->where('id', $soldOld->id)->update([
            'retention_anchor_at' => TehranClock::now()->utc()->subMonths(7),
        ]);

        $deleted = $this->activeAd(2);
        AdStateMachine::transitionAndNotify($deleted->fresh(), Ad::STATUS_DELETED, 'user', $this->user->id); // anchor = now

        $draft = $this->draftAd(); // no anchor: visible through the status list

        $visible = AdHistoryQuery::forUser($this->user)->get()->keyBy('id');

        $this->assertTrue($visible->has((int) $active->id), 'active is always visible');
        $this->assertTrue($visible->has((int) $draft->id), 'draft has no anchor and stays visible');
        $this->assertTrue($visible->has((int) $soldRecent->id), 'sold 5 months ago is inside the window');
        $this->assertTrue($visible->has((int) $deleted->id), 'deleted is visible via withTrashed');
        $this->assertFalse($visible->has((int) $soldOld->id), 'sold 7 months ago is outside the window');

        // the hidden row is NOT gone: it stays for the purge of module L
        $this->assertNotNull(DB::table('ads')->where('id', $soldOld->id)->first());
        $this->assertNull(Ad::query()->find((int) $deleted->id)); // trashed for the normal lookups
        $this->assertNotNull($visible->get((int) $deleted->id), 'the history query sees the trashed row');
    }

    #[Test]
    public function the_history_query_is_scoped_to_its_user(): void
    {
        $owner = $this->makeUser();
        $foreign = $this->activeAd(2, $owner);
        AdStateMachine::transitionAndNotify($foreign->fresh(), Ad::STATUS_SOLD, 'user', $owner->id);

        $this->assertTrue(AdHistoryQuery::forUser($owner)->where('id', $foreign->id)->exists());
        $this->assertFalse(AdHistoryQuery::forUser($this->user)->where('id', $foreign->id)->exists());
    }
}
