<?php

namespace App\Modules\Core\Console;

use App\Modules\Core\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A §5.4/§10: import events from the audit_fallback file (every 10
 * minutes, idempotent by uid).
 */
final class ReplayAuditCommand extends Command
{
    protected $signature = 'audit:replay';

    protected $description = 'Import audit events from the audit_fallback file (idempotent by uid)';

    public function handle(): int
    {
        $file = storage_path('logs/audit-fallback.log');

        if (! file_exists($file)) {
            $this->info('No audit fallback file — nothing to replay.');

            return self::SUCCESS;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $inserted = 0;
        $skipped = 0;
        $kept = [];

        foreach ($lines as $line) {
            $payload = json_decode($line, true);

            if (! is_array($payload) || ! isset($payload['uid'], $payload['event'])) {
                $skipped++;

                continue;
            }

            // Idempotency: unique uid
            if (DB::table('audit_logs')->where('uid', $payload['uid'])->exists()) {
                $skipped++;

                continue;
            }

            try {
                AuditLogger::write([
                    'event' => $payload['event'],
                    'actor' => $payload['actor'] ?? ['type' => 'system', 'id' => null],
                    'subject' => $payload['subject'] ?? null,
                    'meta' => (object) ($payload['meta'] ?? []),
                    'ip' => $payload['ip'] ?? null,
                    'user_agent' => $payload['user_agent'] ?? null,
                    'request_id' => $payload['request_id'] ?? '',
                    'occurred_at' => CarbonImmutable::parse($payload['occurred_at'], 'UTC'),
                    'critical' => false,
                    'uid' => $payload['uid'],
                ]);
                $inserted++;
            } catch (Throwable) {
                // Chain lock busy or transient error → kept for the next run
                $kept[] = $line;
                $this->warn("Replay deferred for uid [{$payload['uid']}].");
            }
        }

        if ($inserted > 0 || $kept === []) {
            file_put_contents($file, $kept === [] ? '' : implode(PHP_EOL, $kept).PHP_EOL, LOCK_EX);
        }

        $this->info("audit:replay — inserted: {$inserted}, skipped: {$skipped}, deferred: ".count($kept));

        return self::SUCCESS;
    }
}
