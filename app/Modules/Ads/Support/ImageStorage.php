<?php

namespace App\Modules\Ads\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * E §9.1 step 9 / §9.3 — where the pictures live. Every file gets a random
 * name (160 bits) that has nothing to do with what the owner typed; the
 * three versions share a directory. Files are written only inside the
 * transaction of AdImageService and removed again when it fails.
 */
final class ImageStorage
{
    public const DISK = 'public_media';

    private const PATH_PATTERN = 'ads/%s/%s';

    /** @var array<int, string> the row columns, in the order the versions are written */
    private const COLUMNS = ['path_original', 'path_medium', 'path_thumb'];

    private function __construct() {}

    /**
     * @return array{path_original: string, path_medium: string, path_thumb: string}
     */
    public static function store(ProcessedImage $image): array
    {
        $name = sprintf(self::PATH_PATTERN, now()->format('y/m'), bin2hex(random_bytes(20)));
        $paths = [
            'path_original' => $name.'.'.$image->extension,
            'path_medium' => $name.'_m.'.$image->extension,
            'path_thumb' => $name.'_t.'.$image->extension,
        ];

        $disk = Storage::disk(self::DISK);
        foreach ([$image->original, $image->medium, $image->thumb] as $index => $variant) {
            $disk->put($paths[self::COLUMNS[$index]], $variant->bytes);
        }

        return $paths;
    }

    /**
     * Removes files whose rows were not committed. A failure here is only
     * logged: a file no row points to is unreachable, and the weekly orphan
     * sweep of E §9.4 collects it.
     *
     * @param  list<array{path_original: string, path_medium: string, path_thumb: string}>  $written
     */
    public static function discard(array $written): void
    {
        if ($written === []) {
            return;
        }

        $paths = [];
        foreach ($written as $files) {
            $paths = [...$paths, ...array_values($files)];
        }

        try {
            Storage::disk(self::DISK)->delete($paths);
        } catch (Throwable $e) {
            // the class only: paths and messages stay out of the log line
            Log::warning('uncommitted image files could not be removed: '.class_basename($e));
        }
    }

    /** The public address of a stored picture (served directly by the web server, E §9.3). */
    public static function url(string $path): string
    {
        return Storage::disk(self::DISK)->url($path);
    }
}
