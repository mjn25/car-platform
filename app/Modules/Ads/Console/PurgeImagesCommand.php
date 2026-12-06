<?php

namespace App\Modules\Ads\Console;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * E §9.4 (E-T45) — daily 04:30. The image FILES of the inactive ads
 * (expired/sold/deleted) of PERSONAL users are physically removed
 * retention.personal_image_days (30) after the ad's retention_anchor_at —
 * the rows STAY (deleted_at set) so the panel can still render the ad.
 * Dealer ads keep their files until the 24-month purge. 200 ads per run.
 */
final class PurgeImagesCommand extends Command
{
    protected $signature = 'ads:purge-images';

    protected $description = 'Remove the image files of aged personal inactive ads (rows stay) — 200 per run';

    public function handle(): int
    {
        $days = (int) Settings::get('retention.personal_image_days');
        $cutoff = TehranClock::now()->utc()->subDays($days);

        $adIds = DB::table('ads')
            ->join('users', 'users.id', '=', 'ads.user_id') // the personal/dealer split (§9.4 assumption)
            ->where('users.type', 'personal')
            ->whereIn('ads.status', [Ad::STATUS_EXPIRED, Ad::STATUS_SOLD, Ad::STATUS_DELETED])
            ->whereNotNull('ads.retention_anchor_at')
            ->where('ads.retention_anchor_at', '<=', $cutoff)
            ->orderBy('ads.id')
            ->limit(200)
            ->pluck('ads.id');

        $disk = Storage::disk('public_media');
        $files = 0;
        foreach ($adIds as $adId) {
            $rows = DB::table('ad_images')->where('ad_id', (int) $adId)->whereNull('deleted_at')->get();
            foreach ($rows as $row) {
                foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
                    $path = (string) $row->{$column};
                    if ($path === '') {
                        continue;
                    }
                    try {
                        if ($disk->exists($path)) {
                            $disk->delete($path);
                            $files++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('ads.purge-images.file', ['path' => $path, 'error' => $e->getMessage()]);
                    }
                }
            }
            DB::table('ad_images')->where('ad_id', (int) $adId)->whereNull('deleted_at')->update(['deleted_at' => now('UTC')]);
        }

        $this->info("ads:purge-images removed {$files} file(s) for {$adIds->count()} ad(s).");

        return self::SUCCESS;
    }
}
