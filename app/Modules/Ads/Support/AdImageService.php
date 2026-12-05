<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdImage;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * E §9 — the pictures of an ad: upload (§9.1), delete and order (§9.2).
 *
 * One transaction per request, and inside it the ad row is the lock: the
 * count, the ceiling and the positions are all decided while the row is
 * locked (E §9.1 step 10), so two parallel requests can never take the last
 * place twice or share a position (E-T32). The slow part — decoding and
 * re-encoding — happens BEFORE the lock. A change on a PUBLISHED ad is one
 * edit session of E §8.1 (AdEditService): revision before, T12 after,
 * events after commit (E-T23). Nothing is ever deleted from disk here.
 */
final class AdImageService
{
    /**
     * Who may change pictures. E §9.1 also lists pending_review and expired;
     * E-T24, E-T51, §8.1 and §11.4 say the opposite, and they win: an ad
     * that is read-only is read-only everywhere.
     */
    private const EDITABLE = [Ad::STATUS_DRAFT, Ad::STATUS_REJECTED, Ad::STATUS_ACTIVE];

    /** @var list<string> the name of what changes here, for the revision and the audit row */
    private const FIELDS = ['images'];

    public function __construct(private readonly ImageProcessor $processor) {}

    /**
     * May the owner change the pictures of this ad right now? The panel pages
     * follow the same list, so they never offer a form the service refuses.
     */
    public static function editable(Ad $ad): bool
    {
        return ! $ad->trashed() && in_array((string) $ad->status, self::EDITABLE, true);
    }

    /**
     * @param  array<int, mixed>  $files  what the request carried under "images"
     * @return array{stored: int, errors: list<array{name: string, message: string}>, reviewed: bool}
     *
     * @throws AdImageException the request as a whole is refused
     */
    public function upload(Ad $ad, int $userId, array $files): array
    {
        self::authorize($ad, $userId);

        $limits = ImageLimits::fromSettings();

        // E §9.1 steps 1–8: every file on its own and before the lock — one
        // bad file never stops the others, and nothing is on disk yet. An
        // empty file field of the form (UPLOAD_ERR_NO_FILE) is not a file
        // the owner chose and is skipped.
        $ready = [];
        $errors = [];
        $chosen = 0;
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $chosen++;
            $name = self::displayName($file);

            try {
                $ready[] = ['name' => $name, 'image' => $this->processor->process($file, $limits)];
            } catch (ImageRejectException $e) {
                $errors[] = ['name' => $name, 'message' => $e->userMessage];
            }
        }
        if ($chosen === 0) {
            throw new AdImageException(__('ads.images.no_files'));
        }
        if ($ready === []) {
            return ['stored' => 0, 'errors' => $errors, 'reviewed' => false]; // nothing changed
        }

        $stored = 0;
        $reviewed = false;

        DB::transaction(function () use ($ad, $userId, $ready, &$errors, &$stored, &$reviewed): void {
            // E §9.1 step 10: the ad row is the lock
            $locked = self::lock($ad, $userId);

            // how many places are really free is decided here, not before
            $maxImages = (int) Settings::get('ads.max_images');
            $count = self::liveCount((int) $locked->id);
            $free = max(0, $maxImages - $count);
            foreach (array_slice($ready, $free) as $refused) {
                $errors[] = ['name' => $refused['name'], 'message' => __('ads.validation.images_max', ['n' => $maxImages])];
            }
            $accepted = array_slice($ready, 0, $free);
            if ($accepted === []) {
                return; // the ceiling: nothing changes, no revision, no T12
            }

            $published = $locked->status === Ad::STATUS_ACTIVE;
            if ($published) {
                AdEditService::open($locked, $userId, self::FIELDS); // §8.1 step 4: the state BEFORE
            }

            // files of THIS attempt only: a retried transaction writes new ones
            $written = [];

            try {
                // steps 9–11: random names, the row with position = max+1, one audit row each
                foreach ($accepted as $item) {
                    $paths = ImageStorage::store($item['image']);
                    $written[] = $paths;
                    $count++;

                    $image = AdImage::create([
                        'ad_id' => (int) $locked->id,
                        'disk' => ImageStorage::DISK,
                        ...$paths,
                        'position' => $count,
                        'width' => $item['image']->original->width,
                        'height' => $item['image']->original->height,
                        'size_bytes' => strlen($item['image']->original->bytes),
                        'sha256' => hash('sha256', $item['image']->original->bytes),
                        'created_at' => now('UTC'),
                    ]);

                    AuditLogger::record(
                        'ad.image_added',
                        Actor::user($userId),
                        Subject::make('ad', (int) $locked->id),
                        ['image_id' => (int) $image->id],
                        false
                    );
                }
                $stored = count($accepted);

                if ($published) {
                    AdEditService::close($locked, $userId, self::FIELDS); // T12 + ad.edited
                    $reviewed = true;
                }
            } catch (Throwable $e) {
                ImageStorage::discard($written); // no file without its row
                throw $e;
            }
        }, 3);

        if ($reviewed) {
            AdEditService::announce(self::fresh($ad), self::FIELDS, $userId); // §8.1 step 8: after commit
        }

        return ['stored' => $stored, 'errors' => $errors, 'reviewed' => $reviewed];
    }

    /**
     * @return bool true = the ad went back to review (it was published)
     *
     * @throws AdImageException a published ad would fall under ads.min_images
     */
    public function remove(Ad $ad, int $userId, int $imageId): bool
    {
        self::authorize($ad, $userId);

        $reviewed = false;

        DB::transaction(function () use ($ad, $userId, $imageId, &$reviewed): void {
            $locked = self::lock($ad, $userId);

            // unknown, already deleted, or a picture of ANOTHER ad: one answer (§13.1)
            $image = AdImage::query()
                ->where('ad_id', (int) $locked->id)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->find($imageId);
            if ($image === null) {
                abort(404);
            }

            $published = $locked->status === Ad::STATUS_ACTIVE;
            if ($published) {
                // E §9.2: a published ad never goes under the floor
                $minImages = (int) Settings::get('ads.min_images');
                if (self::liveCount((int) $locked->id) - 1 < $minImages) {
                    throw new AdImageException(__('ads.validation.images_min', ['n' => $minImages]));
                }

                AdEditService::open($locked, $userId, self::FIELDS);
            }

            $image->delete(); // soft: deleted_at only — the files stay for the purge (E §9.2)
            self::renumber((int) $locked->id);

            AuditLogger::record(
                'ad.image_removed',
                Actor::user($userId),
                Subject::make('ad', (int) $locked->id),
                ['image_id' => (int) $image->id],
                false
            );

            if ($published) {
                AdEditService::close($locked, $userId, self::FIELDS);
                $reviewed = true;
            }
        }, 3);

        if ($reviewed) {
            AdEditService::announce(self::fresh($ad), self::FIELDS, $userId);
        }

        return $reviewed;
    }

    /**
     * @param  array<int, mixed>  $requested  the image ids, in the wanted order
     * @return array{changed: bool, reviewed: bool}
     *
     * @throws AdImageException not a list of distinct ids, or not exactly the pictures of the ad
     */
    public function reorder(Ad $ad, int $userId, array $requested): array
    {
        self::authorize($ad, $userId);

        $ids = [];
        foreach ($requested as $id) {
            if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
                throw new AdImageException(__('ads.images.order_invalid'));
            }
            $ids[] = (int) $id;
        }
        if ($ids === [] || count(array_unique($ids)) !== count($ids)) {
            throw new AdImageException(__('ads.images.order_invalid'));
        }

        $changed = false;
        $reviewed = false;

        DB::transaction(function () use ($ad, $userId, $ids, &$changed, &$reviewed): void {
            $locked = self::lock($ad, $userId);

            /** @var Collection<int, AdImage> $images */
            $images = AdImage::query()
                ->where('ad_id', (int) $locked->id)
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $current = $images->pluck('id')->map(static fn ($id): int => (int) $id)->all();

            // E §9.2: exactly the pictures of the ad — not one missing, not one twice, not one foreign
            if (count($ids) !== count($current) || array_diff($ids, $current) !== [] || array_diff($current, $ids) !== []) {
                throw new AdImageException(__('ads.images.order_invalid'));
            }
            if ($ids === $current) {
                return; // §8.1 step 3: the order it already has is no change
            }

            $published = $locked->status === Ad::STATUS_ACTIVE;
            if ($published) {
                AdEditService::open($locked, $userId, self::FIELDS);
            }

            foreach ($ids as $index => $id) {
                $image = $images->firstWhere('id', $id);
                if ($image === null) {
                    throw new RuntimeException('an image row vanished while its ad was locked');
                }
                $image->position = $index + 1; // 1 = the main picture
                $image->save();
            }
            $changed = true;

            if ($published) {
                AdEditService::close($locked, $userId, self::FIELDS);
                $reviewed = true;
            }
        }, 3);

        if ($reviewed) {
            AdEditService::announce(self::fresh($ad), self::FIELDS, $userId);
        }

        return ['changed' => $changed, 'reviewed' => $reviewed];
    }

    /** §13.1: a foreign ad does not exist (404); a read-only ad is refused (403). */
    private static function authorize(Ad $ad, int $userId): void
    {
        if ((int) $ad->user_id !== $userId) {
            abort(404);
        }
        if (! self::editable($ad)) {
            abort(403);
        }
    }

    /**
     * The same two questions again on the locked row: the state may have
     * changed while the files were processed. Trashed rows are found on
     * purpose, so a deleted ad answers 403 and not 404 (E-T51).
     */
    private static function lock(Ad $ad, int $userId): Ad
    {
        $locked = Ad::withTrashed()->lockForUpdate()->findOrFail((int) $ad->id);
        self::authorize($locked, $userId);

        return $locked;
    }

    private static function liveCount(int $adId): int
    {
        return AdImage::query()->where('ad_id', $adId)->whereNull('deleted_at')->count();
    }

    /** 1 = the main picture, then the rest; a deleted row keeps its old number and is not counted. */
    private static function renumber(int $adId): void
    {
        $images = AdImage::query()
            ->where('ad_id', $adId)
            ->whereNull('deleted_at')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($images->values() as $index => $image) {
            if ((int) $image->position !== $index + 1) {
                $image->position = $index + 1;
                $image->save();
            }
        }
    }

    private static function fresh(Ad $ad): Ad
    {
        return Ad::query()->findOrFail((int) $ad->id);
    }

    /**
     * The name shown next to a message about one file. It is used for
     * nothing else — never for a path.
     */
    private static function displayName(UploadedFile $file): string
    {
        $name = trim(mb_substr(str_replace("\0", '', $file->getClientOriginalName()), 0, 120));

        return $name !== '' ? $name : 'image';
    }
}
