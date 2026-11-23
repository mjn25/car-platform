<?php

namespace App\Modules\Ads\Console;

use App\Modules\Ads\Contracts\ModerationDecision;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Support\AdStateMachine;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * E §6.2.1: system evaluation of pending ads. Runs EVERY MINUTE (cron),
 * batch cap 50 and ~45s per run, idempotent (each row re-checked under
 * lock). approve → active (T3), review/reject → T5/T4; an auto ad past
 * ads.auto_review_max_minutes escapes to the manual queue (E-T56); in
 * manual_only mode the job activates NOTHING (E-T57); an evaluation crash
 * leaves the ad pending for the next run (E-T55); an ad an admin already
 * decided is skipped (E-T62).
 */
final class ModeratePendingCommand extends Command
{
    protected $signature = 'ads:moderate-pending';

    protected $description = 'Evaluate pending_review ads with review_mode=auto (system moderation)';

    private const BATCH_CAP = 50;

    private const TIME_BUDGET_SECONDS = 45;

    public function handle(): int
    {
        // E-T57: in manual_only mode ONLY admins move ads out of the queue
        if (Settings::get('ads.moderation_mode') === 'manual_only') {
            return self::SUCCESS;
        }

        $deadline = now()->addSeconds(self::TIME_BUDGET_SECONDS);
        $ids = DB::table('ads')
            ->where('status', Ad::STATUS_PENDING_REVIEW)
            ->where('review_mode', 'auto')
            ->orderBy('pending_since') // oldest first
            ->limit(self::BATCH_CAP)
            ->pluck('id');

        $slaMinutes = (int) Settings::get('ads.auto_review_max_minutes');
        $processed = 0;
        $gate = app(ModerationGate::class);

        foreach ($ids as $id) {
            if (now()->gte($deadline)) {
                break; // continue in the next run
            }

            $ad = Ad::query()->find((int) $id);
            if ($ad === null || $ad->status !== Ad::STATUS_PENDING_REVIEW || $ad->review_mode !== 'auto') {
                continue; // an admin decided in the meantime (E-T62)
            }

            // E-T56: safety net — a stalled auto ad goes to the manual queue
            if ($ad->pending_since !== null && $ad->pending_since->lt(now('UTC')->subMinutes($slaMinutes))) {
                AdStateMachine::transitionAndNotify($ad, Ad::STATUS_PENDING_REVIEW, 'system', null, 'AUTO_SLA_TIMEOUT');

                continue;
            }

            try {
                $decision = $gate->evaluate($ad);
            } catch (Throwable $e) {
                // E-T55: the ad stays pending_review and is retried next run
                Log::error('ads:moderate-pending evaluate failed for ad '.$ad->id.': '.$e->getMessage());

                continue;
            }

            $transitioned = match ($decision->decision) {
                ModerationDecision::APPROVE => AdStateMachine::transitionAndNotify(
                    $ad, Ad::STATUS_ACTIVE, 'system', null, $decision->ruleCode
                ),
                ModerationDecision::REVIEW => AdStateMachine::transitionAndNotify(
                    $ad, Ad::STATUS_PENDING_REVIEW, 'system', null, $decision->ruleCode, null, $decision->internalNote
                ),
                ModerationDecision::REJECT => AdStateMachine::transitionAndNotify(
                    $ad, Ad::STATUS_REJECTED, 'system', null, $decision->ruleCode, $decision->publicReason, $decision->internalNote
                ),
                default => $ad,
            };
            if ($transitioned->status !== Ad::STATUS_PENDING_REVIEW || $decision->decision === ModerationDecision::REVIEW) {
                $processed++;
            }
        }

        $this->info("ads:moderate-pending processed {$processed} ad(s).");

        return self::SUCCESS;
    }
}
