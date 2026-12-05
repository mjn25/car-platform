<?php

namespace App\Modules\Ads\Support;

/**
 * E §9.3 — the four PHP limits `ads:check-env` judges. The shorthand sizes
 * are read the way PHP itself reads them (ImageMemoryTest is the contract).
 */
final readonly class PhpResourceLimits
{
    public const UNLIMITED = -1;

    public function __construct(
        public readonly int $memoryLimit,
        public readonly int $uploadMaxFilesize,
        public readonly int $postMaxSize,
        public readonly int $maxFileUploads,
    ) {}

    /**
     * @param  array<string, string>|null  $values  the ini values; null = the running process
     */
    public static function fromIni(?array $values = null): self
    {
        $get = static fn (string $key): string => (string) ($values[$key] ?? ini_get($key));

        return new self(
            memoryLimit: self::parseSize($get('memory_limit')),
            uploadMaxFilesize: self::parseSize($get('upload_max_filesize')),
            postMaxSize: self::parseSize($get('post_max_size')),
            maxFileUploads: (int) $get('max_file_uploads'),
        );
    }

    /** K/M/G shorthands; 0 stays 0 (post_max_size: no limit), anything unreadable means unlimited. */
    public static function parseSize(string $value): int
    {
        $value = strtolower(trim($value));
        if ($value === '' || $value[0] === '-') {
            return self::UNLIMITED;
        }

        if (preg_match('/^(\d+)([kmg])?$/', $value, $match) !== 1) {
            return self::UNLIMITED;
        }

        return match ($match[2] ?? '') {
            'k' => (int) $match[1] * 1024,
            'm' => (int) $match[1] * 1024 * 1024,
            'g' => (int) $match[1] * 1024 * 1024 * 1024,
            default => (int) $match[1],
        };
    }
}
