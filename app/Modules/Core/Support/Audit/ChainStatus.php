<?php

namespace App\Modules\Core\Support\Audit;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * A §5/C §10.14: the result of the LAST audit:verify run, kept in the cache
 * so the dashboard (C11) can show the chain-status banner without re-running
 * the command. Written only by VerifyAuditChainCommand.
 */
final class ChainStatus
{
    public const CACHE_KEY = 'audit.verify.last';

    /**
     * @return array{status: string, checked_at: string|null, first_bad_id: int|null}|null
     */
    public static function last(): ?array
    {
        $value = Cache::get(self::CACHE_KEY);
        if (! is_array($value)) {
            return null;
        }

        return [
            'status' => (string) ($value['status'] ?? 'unknown'),
            'checked_at' => isset($value['checked_at']) ? (string) $value['checked_at'] : null,
            'first_bad_id' => isset($value['first_bad_id']) ? (int) $value['first_bad_id'] : null,
        ];
    }

    public static function store(string $status, Carbon $checkedAt, ?int $firstBadId): void
    {
        Cache::forever(self::CACHE_KEY, [
            'status' => $status,
            'checked_at' => $checkedAt->format('Y-m-d H:i:s.u'),
            'first_bad_id' => $firstBadId,
        ]);
    }
}
