<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

class ArchitectureTest extends TestCase
{
    /** فایل‌هایی که اجازه‌ی forceDelete( دارند (Purgerهای بخش L). */
    private const FORCE_DELETE_ALLOWED_DIRS = ['app/Modules/Legal/Purgers', 'app/Modules/Ads/Support/AdPurger.php'];

    /** Bladeهایی که اجازه‌ی {!! دارند: فقط خروجی Markdown-رندرشده (بدون HTML خام؛ html_input=strip). */
    // the terms markdown render AND the blog body render are the only raw
    // echoes — both are the SANITIZED league/commonmark output (strip + unsafe links off)
    private const RAW_BLADE_ALLOWED = [
        'resources/views/terms/page.blade.php',
        'resources/views/public/blog/show.blade.php',
        'resources/views/admin/blog/preview.blade.php',
    ];

    /** فایل‌های مجاز برای نویسه‌ی فارسی در کد. */
    private const PERSIAN_ALLOWED = ['app/Modules/Core/Support/Normalizer.php'];

    private static function base(): string
    {
        return dirname(__DIR__, 2);
    }

    /** @return array<string,string> مسیر نسبی => محتوا */
    private function files(string $dir, string $name): array
    {
        $path = self::base().'/'.$dir;
        if (! is_dir($path)) {
            return [];
        }

        $out = [];
        foreach ((new Finder)->files()->in($path)->name($name) as $f) {
            $rel = str_replace('\\', '/', substr($f->getRealPath(), strlen(self::base()) + 1));
            $out[$rel] = file_get_contents($f->getRealPath());
        }

        return $out;
    }

    public function test_scanner_finds_application_files(): void
    {
        $this->assertNotEmpty($this->files('app', '*.php'), 'اسکنر هیچ فایلی پیدا نکرد؛ تست‌های معماری بی‌اثر می‌شوند.');
    }

    // A-T21
    public function test_no_force_delete_outside_purgers(): void
    {
        $bad = [];
        foreach ($this->files('app', '*.php') as $rel => $code) {
            foreach (self::FORCE_DELETE_ALLOWED_DIRS as $dir) {
                if (str_starts_with($rel, $dir.'/') || $rel === $dir) {
                    continue 2; // dirs of the legal purgers + the documented E purger
                }
            }
            if (str_contains($code, 'forceDelete(')) {
                $bad[] = $rel;
            }
        }
        $this->assertSame([], $bad, 'forceDelete( ممنوع است: '.implode(', ', $bad));
    }

    // A-T22
    public function test_no_raw_blade_output(): void
    {
        $bad = [];
        foreach ($this->files('resources/views', '*.blade.php') as $rel => $code) {
            if (in_array($rel, self::RAW_BLADE_ALLOWED, true)) {
                continue;
            }
            if (str_contains($code, '{!!')) {
                $bad[] = $rel;
            }
        }
        $this->assertSame([], $bad, '{!! ممنوع است: '.implode(', ', $bad));
    }

    // A-T23
    public function test_modules_do_not_use_other_modules_models(): void
    {
        $bad = [];
        foreach ($this->files('app/Modules', '*.php') as $rel => $code) {
            if (! preg_match('#^app/Modules/([^/]+)/#', $rel, $own)) {
                continue;
            }
            if (preg_match_all('#App\\\\Modules\\\\([A-Za-z0-9]+)\\\\Models\\\\#', $code, $m)) {
                foreach ($m[1] as $other) {
                    if ($other !== $own[1]) {
                        $bad[] = "$rel -> $other";
                    }
                }
            }
        }
        $this->assertSame([], $bad, 'وابستگی مدل بین ماژول‌ها: '.implode(', ', $bad));
    }

    public function test_core_does_not_depend_on_other_modules(): void
    {
        $bad = [];
        foreach ($this->files('app/Modules/Core', '*.php') as $rel => $code) {
            if (preg_match('#App\\\\Modules\\\\(?!Core\\\\)[A-Za-z0-9]+\\\\#', $code)) {
                $bad[] = $rel;
            }
        }
        $this->assertSame([], $bad, 'Core نباید به ماژول دیگر وابسته باشد: '.implode(', ', $bad));
    }

    // قاعده Definition of Done: بدون متن فارسی در کد
    public function test_no_persian_text_in_application_code(): void
    {
        $bad = [];
        foreach ($this->files('app', '*.php') as $rel => $code) {
            if (in_array($rel, self::PERSIAN_ALLOWED, true)) {
                continue;
            }
            if (preg_match('/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $code)) {
                $bad[] = $rel;
            }
        }
        $this->assertSame([], $bad, 'متن فارسی داخل کد (باید در lang/fa باشد): '.implode(', ', $bad));
    }

    // C §۱۰.۱/§۱۰.۲ (C-T23): ad mutations in admin code go ONLY through AdAdminService
    public function test_admin_code_mutates_ads_only_through_the_service(): void
    {
        $bad = [];
        foreach ($this->files('app/Modules/Admin', '*.php') as $rel => $code) {
            if (preg_match('/\$ad[a-zA-Z]*->update\(|Ad::query\(\)[^;]*->update\(/', $code)) {
                $bad[] = $rel;
            }
        }
        $this->assertSame([], $bad, 'تغییر آگهی در کد ادمین فقط از AdAdminService: '.implode(', ', $bad));
        $this->assertFileExists('app/Modules/Ads/Support/AdAdminService.php');
    }
}
