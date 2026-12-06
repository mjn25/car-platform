<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Contracts\AdStatsDirectory;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * E §11.3 — the FINAL deletion of an aged ad, invoked only by the legal
 * module (L). Guards: the ad is NOT active/pending, its
 * retention_anchor_at is older than retention.ads_server_months (24) and
 * no legal_hold protects it. In ONE transaction: the image files first (a
 * failing file is logged and skipped — sweep-orphans collects it later,
 * E-T43), then ad_images/ad_revisions/ad_bumps force-deleted, the stats
 * removed through the N contract, the ad force-deleted, and the critical
 * ad.purged audit written with ONLY the ids. ad_status_history and
 * audit_logs survive.
 */
final class AdPurger
{
    private function __construct() {}

    /** One ad, guarded and idempotent. */
    public static function purge(Ad|int $ad): bool
    {
        $id = $ad instanceof Ad ? (int) $ad->id : $ad;
        $purged = false;

        DB::transaction(function () use ($id, &$purged): void {
            $locked = Ad::query()->lockForUpdate()->find($id);
            if ($locked === null || ! self::isEligible($locked)) {
                return; // decided elsewhere / still protected — nothing commits
            }

            self::deleteImageFiles((int) $locked->id);
            DB::table('ad_images')->where('ad_id', $id)->delete();
            DB::table('ad_revisions')->where('ad_id', $id)->delete();
            DB::table('ad_bumps')->where('ad_id', $id)->delete();
            app(AdStatsDirectory::class)->purgeForAd($id);
            $locked->forceDelete();

            AuditLogger::record(
                'ad.purged',
                Actor::system(),
                Subject::make('ad', $id),
                [],
                true
            );
            $purged = true;
        }, 3);

        return $purged;
    }

    /** The batch entry point for L: every currently eligible ad, capped. */
    public static function purgeEligible(?int $limit = 200): int
    {
        $ids = Ad::query()
            ->whereNotIn('status', [Ad::STATUS_ACTIVE, Ad::STATUS_PENDING_REVIEW])
            ->whereNotNull('retention_anchor_at')
            ->where('retention_anchor_at', '<=', self::cutoff())
            ->whereNotIn('id', DB::table('legal_holds')->where('subject_type', 'ad')->select('subject_id'))
            ->orderBy('id')
            ->limit($limit ?? 200)
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            if (self::purge((int) $id)) {
                $count++;
            }
        }

        return $count;
    }

    private static function isEligible(Ad $ad): bool
    {
        if (in_array((string) $ad->status, [Ad::STATUS_ACTIVE, Ad::STATUS_PENDING_REVIEW], true)) {
            return false; // E-T42: active/pending are never purged
        }
        if ($ad->retention_anchor_at === null) {
            return false;
        }
        if (TehranClock::now()->utc()->lt(Carbon::parse($ad->retention_anchor_at)->addMonths((int) Settings::get('retention.ads_server_months')))) {
            return false; // E-T42: younger than the 24 months
        }
        if (DB::table('legal_holds')->where('subject_type', 'ad')->where('subject_id', (int) $ad->id)->exists()) {
            return false; // E-T42: a legal hold protects the ad
        }

        return true;
    }

    private static function cutoff(): Carbon
    {
        return TehranClock::now()->utc()->subMonths((int) Settings::get('retention.ads_server_months'));
    }

    private static function deleteImageFiles(int $adId): void
    {
        $disk = Storage::disk('public_media');
        $rows = DB::table('ad_images')->where('ad_id', $adId)->get();
        foreach ($rows as $row) {
            foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
                $path = (string) $row->{$column};
                if ($path === '') {
                    continue;
                }
                try {
                    $disk->delete($path);
                } catch (\Throwable $e) {
                    // E-T43: one failing file NEVER stops the purge
                    Log::warning('ads.purge.file', ['path' => $path, 'error' => $e->getMessage()]);
                }
            }
        }
    }
}
