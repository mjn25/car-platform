<?php

namespace Tests\Feature\Ads;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * E §۵.۱ / E-T01..E-T04, E-T63: the ad state machine is the ONLY write path
 * over ads.status. Every table transition succeeds with its documented side
 * effects; every other transition throws IllegalTransition; each transition
 * writes one ad_status_history row and one A audit row; a failing CRITICAL
 * audit rolls the transition back.
 */
final class AdStateMachineTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function e_t01_every_table_transition_succeeds_with_its_side_effects(): void
    {
        $userId = $this->makeUser();

        // T1: (new) → draft
        $draft = AdStateMachine::createDraft(['user_id' => $userId], 'user', $userId);
        $this->assertSame(Ad::STATUS_DRAFT, $draft->status);
        $this->assertDatabaseHas('ad_status_history', ['ad_id' => $draft->id, 'from_status' => null, 'to_status' => Ad::STATUS_DRAFT, 'actor_type' => 'user']);

        // T2: draft → pending_review (submit)
        $pending = AdStateMachine::transition($this->adIn(Ad::STATUS_DRAFT, $userId), Ad::STATUS_PENDING_REVIEW, 'user', $userId);
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $pending->status);
        $this->assertSame('auto', $pending->review_mode); // ads.moderation_mode = auto_then_manual
        $this->assertNotNull($pending->pending_since);
        $this->assertNotNull($pending->submitted_at);
        $this->assertNotNull($pending->first_submitted_at);

        // T3: pending_review → active (system approve)
        $active = AdStateMachine::transition($this->adIn(Ad::STATUS_PENDING_REVIEW, $userId), Ad::STATUS_ACTIVE, 'system', null);
        $this->assertSame(Ad::STATUS_ACTIVE, $active->status);
        $this->assertNotNull($active->first_published_at);
        $this->assertNotNull($active->last_activated_at);
        $this->assertNull($active->review_mode);
        $this->assertNotNull($active->expires_at);
        $this->assertNull($active->retention_anchor_at);
        // registry default ads.active_days = 30
        $this->assertSame(30, Settings::get('ads.active_days'));

        // T4: pending_review → rejected (system)
        $rejected = AdStateMachine::transition(
            $this->adIn(Ad::STATUS_PENDING_REVIEW, $userId),
            Ad::STATUS_REJECTED, 'system', null, 'RULE_X', 'دلیل عمومی رد آگهی', 'دلیل داخلی'
        );
        $this->assertSame(Ad::STATUS_REJECTED, $rejected->status);
        $this->assertSame('system', $rejected->rejected_by);
        $this->assertNotNull($rejected->retention_anchor_at);
        $this->assertSame('دلیل عمومی رد آگهی', $rejected->reject_reason_public);

        // T5: pending_review(auto) → pending_review(manual)
        $manual = AdStateMachine::transition($this->adIn(Ad::STATUS_PENDING_REVIEW, $userId), Ad::STATUS_PENDING_REVIEW, 'system', null, 'SLA_TIMEOUT');
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $manual->status);
        $this->assertSame('manual', $manual->review_mode);

        // T6: active → expired (Job), ended_at = expires_at
        $ad = $this->adIn(Ad::STATUS_ACTIVE, $userId);
        DB::table('ads')->where('id', $ad->id)->update(['expires_at' => now('UTC')->subHour()]);
        $expired = AdStateMachine::transition($ad->fresh(), Ad::STATUS_EXPIRED, 'system', null);
        $this->assertSame(Ad::STATUS_EXPIRED, $expired->status);
        $this->assertSame($expired->expires_at->format('Y-m-d H:i'), $expired->ended_at->format('Y-m-d H:i'));
        $this->assertNotNull($expired->retention_anchor_at);

        // T7: expired → pending_review (renew): renewed_count++, ended/anchor cleared
        $renewed = AdStateMachine::transition($this->adIn(Ad::STATUS_EXPIRED, $userId), Ad::STATUS_PENDING_REVIEW, 'user', $userId, 'RENEW');
        $this->assertSame(1, $renewed->renewed_count);
        $this->assertNull($renewed->ended_at);
        $this->assertNull($renewed->retention_anchor_at);

        // T8: active → sold
        $sold = AdStateMachine::transition($this->adIn(Ad::STATUS_ACTIVE, $userId), Ad::STATUS_SOLD, 'user', $userId);
        $this->assertSame(Ad::STATUS_SOLD, $sold->status);
        $this->assertNotNull($sold->ended_at);
        $this->assertNotNull($sold->retention_anchor_at);

        // T9: draft → deleted (user)
        $deleted = AdStateMachine::transition($this->adIn(Ad::STATUS_DRAFT, $userId), Ad::STATUS_DELETED, 'user', $userId);
        $this->assertSame(Ad::STATUS_DELETED, $deleted->status);
        $this->assertNotNull($deleted->deleted_at);
        $this->assertNotNull($deleted->ended_at);

        // T10: active → suspended (admin)
        $suspended = AdStateMachine::transition($this->adIn(Ad::STATUS_ACTIVE, $userId), Ad::STATUS_SUSPENDED, 'admin', 1, null, 'دلیل عمومی تعلیق');
        $this->assertSame(Ad::STATUS_SUSPENDED, $suspended->status);
        $this->assertNotNull($suspended->retention_anchor_at);

        // T11: suspended → active (admin): anchor cleared
        $reinstated = AdStateMachine::transition($this->adIn(Ad::STATUS_SUSPENDED, $userId), Ad::STATUS_ACTIVE, 'admin', 1);
        $this->assertSame(Ad::STATUS_ACTIVE, $reinstated->status);
        $this->assertNull($reinstated->retention_anchor_at);

        // T12: active → pending_review (edit): expires_at untouched
        $ad = $this->adIn(Ad::STATUS_ACTIVE, $userId);
        $expires = $ad->expires_at;
        $reEdited = AdStateMachine::transition($ad, Ad::STATUS_PENDING_REVIEW, 'user', $userId, 'EDIT');
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $reEdited->status);
        $this->assertNull($reEdited->retention_anchor_at);
        $this->assertSame($expires?->format('Y-m-d H:i'), $reEdited->expires_at?->format('Y-m-d H:i'));

        // T13: draft TTL cleanup (Job)
        $stale = $this->adIn(Ad::STATUS_DRAFT, $userId);
        DB::table('ads')->where('id', $stale->id)->update(['updated_at' => now('UTC')->subDays(40)]);
        $swept = AdStateMachine::transition($stale->fresh(), Ad::STATUS_DELETED, 'system', null, 'DRAFT_TTL');
        $this->assertSame(Ad::STATUS_DELETED, $swept->status);

        // T14: (new) → active directly, by an ADMIN only
        $adminMade = AdStateMachine::transition($this->adIn(Ad::STATUS_DRAFT, $userId), Ad::STATUS_ACTIVE, 'admin', 2, 'ADMIN_CREATED');
        $this->assertSame(Ad::STATUS_ACTIVE, $adminMade->status);
        $this->assertSame(2, (int) $adminMade->created_by_admin_id);
        $this->assertNotNull($adminMade->expires_at);
    }

    #[Test]
    public function e_t01b_transitions_outside_the_table_throw_illegal_transition(): void
    {
        $userId = $this->makeUser();

        // draft → active is FORBIDDEN (E-T63 core rule)
        try {
            AdStateMachine::transition($this->adIn(Ad::STATUS_DRAFT, $userId), Ad::STATUS_ACTIVE, 'user', $userId);
            $this->fail('draft → active must throw');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('illegal ad transition', $e->getMessage());
        }

        // active → active (self loop)
        try {
            AdStateMachine::transition($this->adIn(Ad::STATUS_ACTIVE, $userId), Ad::STATUS_ACTIVE, 'user', $userId);
            $this->fail('active → active must throw');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('illegal ad transition', $e->getMessage());
        }

        // rejected → pending_review → active is the ONLY way; a rejected ad
        // cannot jump to expired either
        try {
            AdStateMachine::transition($this->adIn(Ad::STATUS_REJECTED, $userId), Ad::STATUS_EXPIRED, 'user', $userId);
            $this->fail('rejected → expired must throw');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('illegal ad transition', $e->getMessage());
        }
    }

    #[Test]
    public function e_t02_every_transition_writes_history_and_audit_and_critical_failure_rolls_back(): void
    {
        $userId = $this->makeUser();
        $draft = AdStateMachine::createDraft(['user_id' => $userId], 'user', $userId);
        $pending = AdStateMachine::transition($draft->fresh(), Ad::STATUS_PENDING_REVIEW, 'user', $userId);

        // each transition leaves exactly one NEW history row
        $before = DB::table('ad_status_history')->where('ad_id', $pending->id)->count();
        $active = AdStateMachine::transition($pending->fresh(), Ad::STATUS_ACTIVE, 'system', null);
        $this->assertSame($before + 1, DB::table('ad_status_history')->where('ad_id', $active->id)->count());
        $this->assertDatabaseHas('audit_logs', [
            'event_type' => 'ad.status_changed',
            'subject_type' => 'ad',
            'subject_id' => $active->id,
        ]);

        // E-T49: the log carries NO ad text
        $meta = (array) json_decode((string) DB::table('audit_logs')->where('event_type', 'ad.status_changed')->orderByDesc('id')->value('meta'), true);
        $this->assertArrayNotHasKey('description', $meta);
        $this->assertArrayNotHasKey('title', $meta);

        // critical audit failure → ROLLBACK: no history row, no status change
        DB::table('audit_chain_head')->delete();
        try {
            AdStateMachine::transition($active->fresh(), Ad::STATUS_SUSPENDED, 'admin', 1, null, 'دلیل عمومی تعلیق');
            $this->fail('critical audit failure must abort the transition');
        } catch (RuntimeException) {
            // expected: AuditLogger fails closed
        }
        $this->assertSame(Ad::STATUS_ACTIVE, Ad::find($active->id)->status);
        // T1 + T2 + T3 history rows only — the rolled-back transition left nothing
        $this->assertSame(3, DB::table('ad_status_history')->where('ad_id', $active->id)->count());
    }

    #[Test]
    public function e_t04_status_is_never_assigned_outside_the_state_machine(): void
    {
        $machinePath = 'Support'.DIRECTORY_SEPARATOR.'AdStateMachine.php';
        $violations = [];
        foreach ($this->phpFiles('app/Modules/Ads') as $rel => $code) {
            if (str_ends_with($rel, $machinePath)) {
                continue;
            }
            if (preg_match('/->status\s*=[^=]/', $code)) {
                $violations[] = $rel;
            }
        }
        $this->assertSame([], $violations, 'direct ad status writes outside AdStateMachine: '.implode(', ', $violations));
    }

    #[Test]
    public function e_t63_the_transition_table_has_no_draft_or_rejected_to_active(): void
    {
        foreach (AdStateMachine::TRANSITIONS() as [$from, $to, $rule]) {
            // T14 (admin, ADMIN_CREATED) is the ONE documented exception
            if ($rule === AdStateMachine::RULE_ADMIN_CREATED) {
                continue;
            }
            $this->assertFalse(
                in_array($from, [Ad::STATUS_DRAFT, Ad::STATUS_REJECTED], true) && $to === Ad::STATUS_ACTIVE,
                "forbidden transition {$from} → {$to} in the table"
            );
        }
    }

    // ---- helpers ----

    /** Drives a fresh ad into the given status USING the machine only. */
    private function adIn(string $status, int $userId): Ad
    {
        $ad = AdStateMachine::createDraft(['user_id' => $userId], 'user', $userId);
        $path = match ($status) {
            Ad::STATUS_DRAFT => [],
            Ad::STATUS_PENDING_REVIEW => [Ad::STATUS_PENDING_REVIEW],
            Ad::STATUS_ACTIVE => [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_ACTIVE],
            Ad::STATUS_REJECTED => [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_REJECTED],
            Ad::STATUS_EXPIRED => [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_ACTIVE, Ad::STATUS_EXPIRED],
            Ad::STATUS_SOLD => [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_ACTIVE, Ad::STATUS_SOLD],
            Ad::STATUS_DELETED => [Ad::STATUS_DELETED],
            Ad::STATUS_SUSPENDED => [Ad::STATUS_PENDING_REVIEW, Ad::STATUS_ACTIVE, Ad::STATUS_SUSPENDED],
        };
        foreach ($path as $to) {
            if ($to === Ad::STATUS_REJECTED) {
                $ad = AdStateMachine::transition($ad->fresh(), $to, 'system', null, 'RULE', 'دلیل عمومی رد آگهی', 'داخلی');
            } elseif ($to === Ad::STATUS_SUSPENDED) {
                $ad = AdStateMachine::transition($ad->fresh(), $to, 'admin', 1, null, 'دلیل عمومی تعلیق');
            } else {
                $ad = AdStateMachine::transition($ad->fresh(), $to, 'user', $userId);
            }
        }

        return $ad->fresh();
    }

    /** @return array<string,string> relative path => content */
    private function phpFiles(string $dir): array
    {
        $out = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        foreach ($iterator as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
                $rel = substr($f->getPathname(), strlen($dir) + 1);
                $out[$rel] = (string) file_get_contents($f->getPathname());
            }
        }

        return $out;
    }

    private function makeUser(string $status = 'active'): int
    {
        return (int) DB::table('users')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'phone' => '0912'.sprintf('%07d', random_int(0, 9999999)),
            'phone_verified_at' => now(),
            'name' => 'کاربر آزمون',
            'type' => 'personal',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
