<?php

namespace App\Modules\Core\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * A §5.6: monthly pruning of logs older than the retention period
 * (batches of 1000, oldest first).
 * - Rows with a legal hold are never deleted (A-T12).
 * - A checkpoint is created before deletion so audit:verify stays valid
 *   after pruning.
 * - This command is the only permitted audit-log deletion path.
 *
 * Note: until the Settings registry (S1) exists, retention is read from config.
 */
final class PruneAuditCommand extends Command
{
    protected $signature = 'audit:prune {--batch=1000}';

    protected $description = 'Prune audit logs older than the retention period (keeps legal holds, creates checkpoint)';

    public function handle(): int
    {
        $months = (int) config('core.retention.audit_months', 24);
        $batch = max(1, (int) $this->option('batch'));
        $cutoff = CarbonImmutable::now('UTC')->subMonths($months);

        // Pairs with a legal hold (module L draft contract)
        $holds = DB::table('legal_holds')->get(['subject_type', 'subject_id']);
        $holdMap = [];
        foreach ($holds as $hold) {
            $holdMap[$hold->subject_type][] = $hold->subject_id;
        }
        $holdCount = (int) array_sum(array_map('count', $holdMap));

        $pruned = 0;

        while (true) {
            $candidates = DB::table('audit_logs')
                ->where('occurred_at', '<', $cutoff->format('Y-m-d H:i:s.u'))
                ->orderBy('id')
                ->limit($batch + $holdCount + 1)
                ->get(['id', 'subject_type', 'subject_id', 'row_hash', 'occurred_at']);

            $toDelete = $candidates->filter(function ($row) use ($holdMap): bool {
                if ($row->subject_type === null || $row->subject_id === null) {
                    return true;
                }

                $heldIds = $holdMap[$row->subject_type] ?? [];

                return ! in_array($row->subject_id, $heldIds, true);
            })->take($batch);

            if ($toDelete->isEmpty()) {
                break;
            }

            $last = $toDelete->last();

            // Checkpoint before deletion (A §5.6)
            DB::table('audit_chain_checkpoints')->insert([
                'last_pruned_id' => $last->id,
                'last_pruned_hash' => $last->row_hash,
                'pruned_at' => CarbonImmutable::now('UTC'),
            ]);

            DB::table('audit_logs')->whereIn('id', $toDelete->pluck('id')->all())->delete();
            $pruned += $toDelete->count();

            if ($candidates->count() < $batch + $holdCount + 1) {
                break;
            }
        }

        $this->info("audit:prune — deleted {$pruned} rows older than {$months} months (cutoff {$cutoff->toDateString()}), legal holds preserved.");

        return self::SUCCESS;
    }
}
