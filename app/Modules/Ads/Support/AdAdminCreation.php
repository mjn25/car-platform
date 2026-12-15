<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdImage;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

/**
 * C §10 (US-ADM-01, permission ads.create_for_user): an admin enters an ad
 * ON BEHALF of a user. The write path lives HERE in the Ads module (the
 * C-T23 seam — admin code never touches the Ads models directly) and rides
 * the SAME machine as the owner flow: T1 draft (the audit row is attributed
 * to the ADMIN), §6.3 soft field save, the §9.1 image pipeline for the
 * pictures the admin uploads, and §6.2 submit — the limits, the FULL
 * validation and the moderation gate behave exactly like an owner submit.
 *
 * The ad belongs to the chosen user from the first second: their
 * contact_phone snapshot, their counters, their panel. The only difference
 * is who typed it, and that stays in the audit trail.
 */
final class AdAdminCreation
{
    private function __construct() {}

    /**
     * @param  array<string, mixed>  $input  the §7 field input (checked soft)
     * @param  list<UploadedFile>  $files  the uploaded pictures (optional)
     * @param  bool  $submit  run the §6.2 submit pipeline after the save
     * @return array{ad: Ad, image_errors: list<string>, submitted: bool}
     *
     * @throws AdValidationException field errors (submit step)
     * @throws AdSubmitException limits / already submitted (submit step)
     * @throws RuntimeException the owner is not active or the draft ceiling hit
     */
    public static function create(int $adminId, object $user, array $input, array $files, bool $submit): array
    {
        $record = app(UserDirectory::class)->find((int) $user->id);
        if ($record === null || $record->status !== 'active') {
            // E-T05: an ad can never be opened for a suspended/banned owner
            throw new RuntimeException(__('ads.errors.user_not_active'));
        }

        $ad = AdStateMachine::createDraft([
            'user_id' => (int) $user->id,
            'contact_phone' => $record->phone,
        ], 'admin', $adminId);

        // §6.3 soft validation on the typed fields, then the draft fill
        [$errors, $data] = AdValidator::checkSoft($input);
        if ($errors !== []) {
            throw new AdValidationException($errors);
        }
        $ad->fill($data);
        $ad->row_version += 1;
        $ad->save();

        // §9.1: the admin's pictures ride the SAME re-encode pipeline — one
        // bad file never stops the others, the per-file errors travel back
        $imageErrors = self::storeImages($adminId, $ad, $files);

        $submitted = false;
        if ($submit) {
            AdService::submit($ad, $user);
            $submitted = true;
        }

        AuditLogger::record(
            'ad.created_by_admin',
            Actor::admin($adminId),
            Subject::make('ad', (int) $ad->id),
            ['user_id' => (string) $user->id, 'submitted' => $submitted ? '1' : '0'],
            false
        );

        return ['ad' => $ad->fresh() ?? $ad, 'image_errors' => $imageErrors, 'submitted' => $submitted];
    }

    /**
     * The admin's pictures through the hardened §9.1 pipeline, attributed to
     * the admin actor. Files are processed BEFORE any row is written; a
     * failing store rolls its own file back.
     *
     * @param  list<UploadedFile>  $files
     * @return list<string> per-file user-facing errors
     */
    private static function storeImages(int $adminId, Ad $ad, array $files): array
    {
        $limits = ImageLimits::fromSettings();
        $errors = [];
        $ready = [];

        foreach ($files as $file) {
            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $ready[] = ['image' => app(ImageProcessor::class)->process($file, $limits)];
            } catch (ImageRejectException $e) {
                $errors[] = $e->userMessage;
            } catch (Throwable) {
                $errors[] = __('ads.images.cannot_process');
            }
        }

        if ($ready === []) {
            return $errors;
        }

        $maxImages = (int) Settings::get('ads.max_images');
        $count = AdImage::query()->where('ad_id', (int) $ad->id)->whereNull('deleted_at')->count();
        $accepted = array_slice($ready, 0, max(0, $maxImages - $count));
        if (count($ready) > count($accepted)) {
            $errors[] = __('ads.validation.images_max', ['n' => $maxImages]);
        }

        $written = [];
        try {
            foreach ($accepted as $item) {
                $paths = ImageStorage::store($item['image']);
                $written[] = $paths;
                $count++;

                $image = AdImage::create([
                    'ad_id' => (int) $ad->id,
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
                    Actor::admin($adminId),
                    Subject::make('ad', (int) $ad->id),
                    ['image_id' => (int) $image->id],
                    false
                );
            }
        } catch (Throwable $e) {
            ImageStorage::discard($written); // no file without its row
            throw $e;
        }

        return $errors;
    }
}
