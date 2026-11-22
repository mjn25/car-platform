<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Support\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * A §۵.۴/§۱۰: بازمحاسبه زنجیره هش از آخرین checkpoint (روزانه ۰۳:۳۰ تهران، ایدمپوتنت).
 * هر ناهماهنگی: شناسه ردیف گزارش می‌شود (A-T10).
 */
final class VerifyAuditChainCommand extends Command
{
    protected $signature = 'audit:verify';

    protected $description = 'Verify the integrity of the audit log hash chain from the last checkpoint';

    public function handle(): int
    {
        $checkpoint = DB::table('audit_chain_checkpoints')
            ->orderByDesc('id')
            ->first();

        if ($checkpoint !== null) {
            $startId = (int) $checkpoint->last_pruned_id;
            $expectedPrev = $checkpoint->last_pruned_hash;
            $checkpointLabel = (string) $checkpoint->id;
        } else {
            $startId = 0;
            $expectedPrev = AuditLogger::GENESIS_HASH;
            $checkpointLabel = 'genesis';
        }

        $rows = DB::table('audit_logs')
            ->where('id', '>', $startId)
            ->orderBy('id')
            ->get(['id', 'occurred_at', 'event_type', 'actor_type', 'actor_id', 'subject_type', 'subject_id', 'ip', 'meta', 'prev_hash', 'row_hash']);

        foreach ($rows as $row) {
            if ($row->prev_hash !== $expectedPrev) {
                $this->error("Audit chain broken: row [{$row->id}] prev_hash does not match previous row_hash/checkpoint.");
                $this->error('First mismatching row id: '.$row->id);

                return self::FAILURE;
            }

            $metaJson = AuditLogger::canonicalJson(json_decode($row->meta ?? '{}', true) ?? []);

            $recomputed = AuditLogger::hashRow(
                $expectedPrev,
                $row->id,
                $row->occurred_at,
                $row->event_type,
                $row->actor_type,
                $row->actor_id,
                $row->subject_type,
                $row->subject_id,
                $row->ip,
                $metaJson,
            );

            if (! hash_equals($recomputed, $row->row_hash)) {
                $this->error("Audit chain broken: row [{$row->id}] row_hash mismatch (data was tampered with).");
                $this->error('First mismatching row id: '.$row->id);

                return self::FAILURE;
            }

            $expectedPrev = $row->row_hash;
        }

        $this->info("Audit chain OK — {$rows->count()} rows verified since checkpoint {$checkpointLabel}.");

        return self::SUCCESS;
    }
}
