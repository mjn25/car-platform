<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * A §۱۱ / A-T21, A-T22, A-T23: قواعد معماری با اسکن کد.
 */
final class ArchitectureTest extends TestCase
{
    /** @return list<string> */
    private function phpFiles(string $baseDir): array
    {
        $files = [];
        if (! is_dir($baseDir)) {
            return $files;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /** @return list<string> */
    private function bladeFiles(): array
    {
        return $this->phpFiles(resource_path('views'));
    }

    #[Test]
    public function a_t21_no_force_delete_outside_purgers(): void
    {
        $violations = [];

        foreach ($this->phpFiles(app_path()) as $file) {
            // فقط Purgerهای بخش L مجاز به forceDelete هستند
            if (str_contains($file, 'Purger')) {
                continue;
            }

            $content = file_get_contents($file);
            if (preg_match('/->\s*forceDelete\s*\(/', $content) || str_contains($content, '::forceDelete(')) {
                $violations[] = $file;
            }
        }

        $this->assertSame([], $violations, 'forceDelete() outside Purgers found in: '.implode(', ', $violations));
    }

    #[Test]
    public function a_t22_no_raw_blade_output_except_allowlist(): void
    {
        $allowlistFile = base_path('docs/qa/blade-raw-allowlist.txt');
        $allowlist = file_exists($allowlistFile)
            ? array_filter(array_map('trim', file($allowlistFile, FILE_IGNORE_NEW_LINES) ?: []))
            : [];

        $violations = [];

        foreach ($this->bladeFiles() as $file) {
            if (in_array($file, $allowlist, true)) {
                continue;
            }

            if (str_contains((string) file_get_contents($file), '{!!')) {
                $violations[] = $file;
            }
        }

        $this->assertSame([], $violations, 'Raw Blade output {!! !!} found in: '.implode(', ', $violations));
    }

    #[Test]
    public function a_t23_modules_do_not_reference_each_others_models(): void
    {
        $modulesDir = app_path('Modules');
        $this->assertDirectoryExists($modulesDir, 'app/Modules must exist (A §۲ folder structure).');

        $modules = array_map('basename', glob($modulesDir.'/*', GLOB_ONLYDIR) ?: []);
        $violations = [];

        foreach ($modules as $module) {
            foreach ($this->phpFiles($modulesDir.'/'.$module) as $file) {
                $content = (string) file_get_contents($file);

                foreach ($modules as $other) {
                    if ($other === $module) {
                        continue;
                    }

                    // ماژول‌ها به مدل‌های Eloquent یکدیگر وابسته نیستند (قاعده مرز A §۲)
                    if (preg_match('/App\\\\Modules\\\\'.preg_quote($other, '/').'\\\\Models\\\\/', $content)) {
                        $violations[] = "$file references App\\Modules\\{$other}\\Models";
                    }
                }
            }
        }

        $this->assertSame([], $violations, 'Cross-module model usage found: '.implode('; ', $violations));
    }

    #[Test]
    public function module_directory_structure_follows_a2(): void
    {
        foreach (['app/Modules/Core/Support', 'app/Modules/Core/Http/Middleware'] as $dir) {
            $this->assertDirectoryExists(base_path($dir), "Missing required Core folder: {$dir}");
        }
    }
}
