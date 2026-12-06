<?php

namespace App\Modules\Ads\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * E §9.4 (E-T43) — weekly. Files on the public_media disk that no
 * ad_images row references (all rows, deleted included) and that are
 * older than 24 hours are removed — 1000 files per run. Fresh files are
 * mid-upload or mid-pipeline and must survive.
 */
final class SweepOrphansCommand extends Command
{
    protected $signature = 'ads:sweep-orphans';

    protected $description = 'Delete the unreferenced public_media files older than 24 hours — 1000 per run';

    public function handle(): int
    {
        $disk = Storage::disk('public_media');

        $referenced = [];
        foreach (DB::table('ad_images')->get() as $row) {
            foreach (['path_original', 'path_medium', 'path_thumb'] as $column) {
                if ((string) $row->{$column} !== '') {
                    $referenced[(string) $row->{$column}] = true;
                }
            }
        }

        $cutoff = now('UTC')->getTimestamp() - 24 * 3600;
        $deleted = 0;
        foreach ($disk->allFiles() as $file) {
            if (isset($referenced[$file])) {
                continue;
            }
            if ($disk->lastModified($file) > $cutoff) {
                continue;
            }
            $disk->delete($file);
            $deleted++;
            if ($deleted >= 1000) {
                break; // the next run continues
            }
        }

        $this->info("ads:sweep-orphans removed {$deleted} orphan file(s).");

        return self::SUCCESS;
    }
}
