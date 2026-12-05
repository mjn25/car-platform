<?php

namespace App\Modules\Ads\Support;

/**
 * One line of the ads:check-env report (E §9.3): what was asked, how it
 * ended and what to do about it. fail = the pipeline cannot run; warn =
 * it runs, degraded (JPEG instead of WebP, small request batches).
 */
final readonly class EnvCheck
{
    public const OK = 'ok';

    public const WARN = 'warn';

    public const FAIL = 'fail';

    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $status,
        public readonly string $detail,
    ) {}
}
