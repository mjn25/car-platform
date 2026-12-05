<?php

namespace App\Modules\Ads\Console;

use App\Modules\Ads\Support\EnvCheck;
use App\Modules\Ads\Support\ImageEnvironmentChecker;
use Illuminate\Console\Command;

/**
 * E §9.3 — proves that THIS host can run the picture pipeline: GD, WebP,
 * EXIF, the PHP limits against the settings, the media directory, the rules
 * file — and, with a real probe request, that PHP does not run inside the
 * media directory (E-T34, SEC-T41). One FAIL → exit code 1; a WARN means a
 * degraded but working pipeline and does not block.
 */
final class CheckEnvCommand extends Command
{
    protected $signature = 'ads:check-env';

    protected $description = 'Checks that this host can run the ad picture pipeline (E §9.3).';

    public function handle(ImageEnvironmentChecker $checker): int
    {
        $failures = 0;

        foreach ($checker->check() as $check) {
            // [OK]   title / [WARN] title / [FAIL] title, then one indented detail line
            $this->line(sprintf('%-7s%s', '['.strtoupper($check->status).']', $check->title));
            $this->line(str_repeat(' ', 7).$check->detail);

            if ($check->status === EnvCheck::FAIL) {
                $failures++;
            }
        }

        if ($failures > 0) {
            $this->error("The picture pipeline is NOT ready. Fix the {$failures} failed check(s) first.");

            return self::FAILURE;
        }

        $this->info('The picture pipeline is ready.');

        return self::SUCCESS;
    }
}
