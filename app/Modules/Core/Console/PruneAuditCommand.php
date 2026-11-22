<?php

namespace App\Modules\Core\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * A §۵.۶: حذف ماهانه لاگ‌های قدیمی‌تر از retention (دسته ۱۰۰۰تایی از قدیمی‌ترین).
 * - ردیف‌های دارای legal hold حذف نمی‌شوند (A-T12).
 * - پیش از حذف، checkpoint ساخته می‌شود تا audit:verify پس از حذف هم معتبر بماند.
 * - تنها مسیر مجاز حذف لاگ همین دستور است.
 *
 * توجه: تا ساخت رجیستری Settings در S1، مدت نگهداری از config خوانده می‌شود.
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

        // جفت‌های دارای legal hold (قرارداد پیش‌نویس L)
        $holds = DB::table('legal_holds')->get(['subject_type', 'subject_id']);
        $holdMap = [];
        foreach ($holds as $hold) {
            $holdMap[$hold->subject_type][] = $hold->subject_id;
        }

        $pruned = 0;

        while (true) {
            $query = DB::table('audit_logs')
                ->where('occurred_at', '<', $cutoff->format('Y-m-d H:i:s.u'))
                ->orderBy('id')
                ->limit($batch + count($holdMap, COUNT_RECURSIVE) + 1);

            $candidates = $query->get(['id', 'subject_type', 'subject_id', 'row_hash', 'occurred_at']);

            $toDelete = $candidates->filter(function ($row) use ($holdMap) {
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

            // checkpoint پیش از حذف (A §۵.۶)
            DB::table('audit_chain_checkpoints')->insert([
                'last_pruned_id' => $last->id,
                'last_pruned_hash' => $last->row_hash,
                'pruned_at' => CarbonImmutable::now('UTC'),
            ]);

            DB::table('audit_logs')->whereIn('id', $toDelete->pluck('id')->all())->delete();
            $pruned += $toDelete->count();

            if ($candidates->count() < $batch) {
                break;
            }
        }

        $this->info("audit:prune — deleted {$pruned} rows older than {$months} months (cutoff {$cutoff->toDateString()}), legal holds preserved.");

        return self::SUCCESS;
    }
}
