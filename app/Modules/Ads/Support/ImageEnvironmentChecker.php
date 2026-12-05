<?php

namespace App\Modules\Ads\Support;

use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * E §9.3 — the questions behind ads:check-env, asked against the REAL host:
 * what the PHP build can do, whether the PHP limits cover the settings, and
 * whether the media directory is writable, protected by the rules file of
 * §9.3 byte for byte, and closed for PHP execution (probed with a real
 * request — E-T34, SEC-T41). One FAIL means the pipeline must not run.
 */
final class ImageEnvironmentChecker
{
    /** The rules file of E §9.3. The repository ships it (public/media/.htaccess); the host must keep it byte for byte. */
    public const MEDIA_HTACCESS = <<<'HTACCESS'
        Options -Indexes
        php_flag engine off
        RemoveHandler .php .phtml .phar
        <FilesMatch "\.(php|phtml|phar|html?|js|svg)$">
            Require all denied
        </FilesMatch>
        <IfModule mod_headers.c>
            Header set Cache-Control "public, max-age=31536000, immutable"
            Header set X-Content-Type-Options "nosniff"
        </IfModule>
        HTACCESS;

    public function __construct(
        private readonly ImageCapabilities $capabilities,
        private readonly PhpResourceLimits $limits,
        private readonly ?ImageLimits $imageLimits = null,
    ) {}

    /**
     * @return array<string, EnvCheck>
     */
    public function check(): array
    {
        $imageLimits = $this->imageLimits ?? ImageLimits::fromSettings();
        $maxImages = (int) Settings::get('ads.max_images');

        $checks = [];
        $checks['gd'] = $this->gd();
        $checks['webp_encode'] = $this->webpEncode();
        $checks['webp_decode'] = $this->webpDecode();
        $checks['exif'] = $this->exif();
        $checks['memory_limit'] = $this->memoryLimit($imageLimits);
        $checks['upload_max_filesize'] = $this->uploadMaxFilesize($imageLimits);
        $checks['post_max_size'] = $this->postMaxSize($imageLimits, $maxImages);
        $checks['max_file_uploads'] = $this->maxFileUploads($maxImages);
        $checks['media_disk'] = $this->mediaDisk();
        $checks['media_htaccess'] = $this->mediaHtaccess();
        $checks['php_in_media'] = $this->phpInMedia();

        return $checks;
    }

    private function gd(): EnvCheck
    {
        if ($this->capabilities->gd) {
            return new EnvCheck('gd', 'GD', EnvCheck::OK, 'GD is available; pictures are decoded and re-encoded.');
        }

        return new EnvCheck('gd', 'GD', EnvCheck::FAIL, 'GD is not available; the picture pipeline cannot run.');
    }

    private function webpEncode(): EnvCheck
    {
        if ($this->capabilities->webpEncode) {
            return new EnvCheck('webp_encode', 'WebP encode', EnvCheck::OK, 'GD writes WebP (quality ads.image.webp_quality).');
        }

        // E §9.1 step 7: the documented fallback, worth a warning, not a blocker
        return new EnvCheck('webp_encode', 'WebP encode', EnvCheck::WARN, 'GD cannot write WebP; pictures are stored as JPEG instead (E §9.1 step 7).');
    }

    private function webpDecode(): EnvCheck
    {
        if ($this->capabilities->webpDecode) {
            return new EnvCheck('webp_decode', 'WebP decode', EnvCheck::OK, 'GD reads WebP uploads.');
        }

        return new EnvCheck('webp_decode', 'WebP decode', EnvCheck::WARN, 'GD cannot read WebP; WebP uploads are refused, JPEG and PNG still work.');
    }

    private function exif(): EnvCheck
    {
        if ($this->capabilities->exif) {
            return new EnvCheck('exif', 'EXIF', EnvCheck::OK, 'EXIF is available; the JPEG orientation is applied and then dropped.');
        }

        // E §9.1 step 5 is impossible → fail closed (SEC-T39)
        return new EnvCheck('exif', 'EXIF', EnvCheck::FAIL, 'EXIF is not available; the orientation step of E §9.1 step 5 cannot run, so the pipeline refuses pictures.');
    }

    private function memoryLimit(ImageLimits $imageLimits): EnvCheck
    {
        $needed = ImageMemory::requiredBytes($imageLimits->maxPixels, 1, $imageLimits->maxBytes);

        if ($this->limits->memoryLimit === PhpResourceLimits::UNLIMITED) {
            return new EnvCheck('memory_limit', 'memory_limit', EnvCheck::OK, 'memory_limit is unlimited.');
        }

        if ($this->limits->memoryLimit >= $needed) {
            return new EnvCheck('memory_limit', 'memory_limit', EnvCheck::OK, sprintf(
                'memory_limit (%s) covers a picture at the pixel ceiling (about %s needed).',
                self::short($this->limits->memoryLimit),
                self::short($needed),
            ));
        }

        if ($needed <= ImageMemory::RAISE_CAP_BYTES) {
            return new EnvCheck('memory_limit', 'memory_limit', EnvCheck::WARN, sprintf(
                'memory_limit (%s) is below what a ceiling-size picture needs (%s); the upload code raises it at run time, up to %s.',
                self::short($this->limits->memoryLimit),
                self::short($needed),
                self::short(ImageMemory::RAISE_CAP_BYTES),
            ));
        }

        return new EnvCheck('memory_limit', 'memory_limit', EnvCheck::FAIL, sprintf(
            'a picture at the pixel ceiling would need %s — beyond what the runtime raise can ever cover (%s).',
            self::short($needed),
            self::short(ImageMemory::RAISE_CAP_BYTES),
        ));
    }

    private function uploadMaxFilesize(ImageLimits $imageLimits): EnvCheck
    {
        if ($this->limits->uploadMaxFilesize < $imageLimits->maxBytes) {
            return new EnvCheck('upload_max_filesize', 'upload_max_filesize', EnvCheck::FAIL, sprintf(
                'upload_max_filesize (%s) is below ads.image.max_mb (%s): every picture would be stopped by PHP.',
                self::short($this->limits->uploadMaxFilesize),
                self::short($imageLimits->maxBytes),
            ));
        }

        return new EnvCheck('upload_max_filesize', 'upload_max_filesize', EnvCheck::OK, sprintf(
            'upload_max_filesize (%s) carries a picture of ads.image.max_mb (%s).',
            self::short($this->limits->uploadMaxFilesize),
            self::short($imageLimits->maxBytes),
        ));
    }

    private function postMaxSize(ImageLimits $imageLimits, int $maxImages): EnvCheck
    {
        if ($this->limits->postMaxSize <= 0) {
            return new EnvCheck('post_max_size', 'post_max_size', EnvCheck::OK, 'post_max_size is unlimited.');
        }

        if ($this->limits->postMaxSize < $imageLimits->maxBytes) {
            return new EnvCheck('post_max_size', 'post_max_size', EnvCheck::FAIL, sprintf(
                'post_max_size (%s) cannot carry even ONE picture of ads.image.max_mb (%s).',
                self::short($this->limits->postMaxSize),
                self::short($imageLimits->maxBytes),
            ));
        }

        if ($this->limits->postMaxSize < $imageLimits->maxBytes * $maxImages) {
            return new EnvCheck('post_max_size', 'post_max_size', EnvCheck::WARN, sprintf(
                'a full request of %d pictures does not fit into post_max_size (%s < %s); owners upload in smaller batches.',
                $maxImages,
                self::short($this->limits->postMaxSize),
                self::short($imageLimits->maxBytes * $maxImages),
            ));
        }

        return new EnvCheck('post_max_size', 'post_max_size', EnvCheck::OK, sprintf(
            'post_max_size (%s) carries a full request of %d pictures.',
            self::short($this->limits->postMaxSize),
            $maxImages,
        ));
    }

    private function maxFileUploads(int $maxImages): EnvCheck
    {
        if ($this->limits->maxFileUploads < $maxImages) {
            return new EnvCheck('max_file_uploads', 'max_file_uploads', EnvCheck::WARN, sprintf(
                'PHP accepts only %d files per request; ads.max_images is %d.',
                $this->limits->maxFileUploads,
                $maxImages,
            ));
        }

        return new EnvCheck('max_file_uploads', 'max_file_uploads', EnvCheck::OK, sprintf(
            'PHP accepts %d files per request, at least ads.max_images (%d).',
            $this->limits->maxFileUploads,
            $maxImages,
        ));
    }

    private function mediaDisk(): EnvCheck
    {
        $probe = '__probe_'.bin2hex(random_bytes(8)).'.tmp';

        try {
            $disk = Storage::disk(ImageStorage::DISK);
            $disk->put($probe, 'probe');
            $read = $disk->get($probe);
            $disk->delete($probe);
        } catch (Throwable $e) {
            return new EnvCheck('media_disk', 'Media disk', EnvCheck::FAIL, 'the media directory is not usable: '.class_basename($e));
        }

        if ($read !== 'probe') {
            return new EnvCheck('media_disk', 'Media disk', EnvCheck::FAIL, 'a probe file could not be read back.');
        }

        return new EnvCheck('media_disk', 'Media disk', EnvCheck::OK, 'the media directory is writable and readable.');
    }

    private function mediaHtaccess(): EnvCheck
    {
        try {
            $content = (string) Storage::disk(ImageStorage::DISK)->get('.htaccess');
        } catch (Throwable) {
            return new EnvCheck('media_htaccess', 'Media .htaccess', EnvCheck::FAIL, 'the rules file public/media/.htaccess is MISSING.');
        }

        if ($content !== self::MEDIA_HTACCESS) {
            return new EnvCheck('media_htaccess', 'Media .htaccess', EnvCheck::FAIL, 'the rules file was changed; every byte of E §9.3 has to be there.');
        }

        return new EnvCheck('media_htaccess', 'Media .htaccess', EnvCheck::OK, 'the rules file of E §9.3 is in place.');
    }

    private function phpInMedia(): EnvCheck
    {
        $disk = null;
        $marker = bin2hex(random_bytes(8));
        $probe = '__probe_'.bin2hex(random_bytes(8)).'.php';
        $check = new EnvCheck('php_in_media', 'PHP in media', EnvCheck::FAIL, 'the probe was not run.');

        try {
            $disk = Storage::disk(ImageStorage::DISK);
            $disk->put($probe, "<?php echo '<{$marker}>';");

            try {
                $response = Http::connectTimeout(5)->timeout(15)->withoutRedirecting()->get($this->mediaUrl($probe));
                $status = $response->status();

                if ($status === 403) {
                    // "Require all denied" of the rules file (E §9.3)
                    $check = new EnvCheck('php_in_media', 'PHP in media', EnvCheck::OK, 'PHP inside the media directory is denied (HTTP 403).');
                } elseif (str_contains((string) $response->body(), $marker)) {
                    $check = new EnvCheck('php_in_media', 'PHP in media', EnvCheck::FAIL, "a .php file inside the media directory was EXECUTED (HTTP {$status}) — the rules file is not being obeyed.");
                } else {
                    $check = new EnvCheck('php_in_media', 'PHP in media', EnvCheck::FAIL, "the probe request answered HTTP {$status} — the question stays open, treat the host as unprotected.");
                }
            } catch (Throwable $e) {
                $check = new EnvCheck('php_in_media', 'PHP in media', EnvCheck::FAIL, 'the probe request failed: '.class_basename($e));
            }
        } catch (Throwable $e) {
            $check = new EnvCheck('php_in_media', 'PHP in media', EnvCheck::FAIL, 'the probe file could not be written: '.class_basename($e));
        } finally {
            if ($disk !== null) {
                try {
                    $disk->delete($probe); // no probe file is left behind, whatever the answer was
                } catch (Throwable) {
                }
            }
        }

        return $check;
    }

    /**
     * The address of a media file, the way the web server is asked about it.
     * The value comes from the disk CONFIGURATION — a fake disk (tests) does
     * not inherit the url, and a relative one is anchored to the app url.
     */
    private function mediaUrl(string $path): string
    {
        $base = (string) config('filesystems.disks.'.ImageStorage::DISK.'.url');
        if (! str_starts_with($base, 'http://') && ! str_starts_with($base, 'https://')) {
            $base = rtrim((string) url('media'), '/');
        }

        return rtrim($base, '/').'/'.$path;
    }

    /** A byte size in the largest unit that keeps one digit after the point. */
    private static function short(int $bytes): string
    {
        if ($bytes >= 1024 * 1024 * 1024) {
            return rtrim(rtrim(sprintf('%.1F', $bytes / (1024 * 1024 * 1024)), '0'), '.').' GiB';
        }
        if ($bytes >= 1024 * 1024) {
            return rtrim(rtrim(sprintf('%.1F', $bytes / (1024 * 1024)), '0'), '.').' MiB';
        }
        if ($bytes >= 1024) {
            return rtrim(rtrim(sprintf('%.1F', $bytes / 1024), '0'), '.').' KiB';
        }

        return $bytes.' B';
    }
}
