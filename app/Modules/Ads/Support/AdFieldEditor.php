<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Contracts\AdDraftData;
use App\Modules\Ads\Contracts\ModerationGate;
use App\Modules\Ads\Models\Ad;
use Illuminate\Support\Facades\DB;

/**
 * E §8.1 — the owner edits the FIELDS of a submitted ad. The form carries
 * row_version (step 1, E-T22); the locked fields froze at the first submit
 * (E-T21); the full validation and the content gate run for the CHANGED
 * fields only and a refusal saves NOTHING (E-T25); a real change on an
 * ACTIVE ad is one edit session — revision BEFORE, T12, ad.edited with the
 * field names, the events after commit (steps 4..8, E-T23); an edit without
 * real changes changes nothing at all (step 3, E-T60). An edit on a
 * REJECTED ad is a plain save (no revision, no review) — the resubmission
 * runs the full pipeline again (T2).
 */
final class AdFieldEditor
{
    /** E §8.1: frozen after `first_submitted_at` for the OWNER (admin: module C with ads.edit_locked). */
    public const LOCKED = ['brand_id', 'model_id', 'trim_id', 'year', 'year_calendar', 'condition'];

    /** The states a field edit may touch (§8.1/§13.2); everything else is 403. */
    private const EDITABLE = [Ad::STATUS_REJECTED, Ad::STATUS_ACTIVE];

    private function __construct() {}

    /**
     * @param  array<string, mixed>  $input  the form's fields (row_version handled separately)
     * @return array{changed: bool, reviewed: bool, fields: list<string>}
     *
     * @throws AdValidationException field errors (locked fields, validation, content gate)
     * @throws AdSubmitException the form's row_version is stale
     */
    public static function edit(Ad $ad, int $userId, array $input, int $formRowVersion): array
    {
        if ((int) $ad->user_id !== $userId) {
            abort(404); // §13.1: existence is not disclosed
        }
        if (! in_array((string) $ad->status, self::EDITABLE, true)) {
            abort(403); // §11.4: write routes exist only for draft/rejected/active
        }

        $input = collect($input)->only(AdValidator::fields())->all();
        $stored = $ad->only(AdValidator::fields());

        // E-T21: the locked fields accept only their current value after the first submit
        if ($ad->first_submitted_at !== null) {
            foreach (self::LOCKED as $field) {
                if (array_key_exists($field, $input) && self::differs($input[$field], $stored[$field])) {
                    throw new AdValidationException([$field => __('ads.validation.locked_after_submit')]);
                }
            }
        }

        // E §8.1 step 2: full validation on the merged data — errors save nothing
        [$errors, , $normalized] = AdValidator::checkFull(self::merged($stored, $input));
        if ($errors !== []) {
            throw new AdValidationException($errors);
        }

        $changed = [];
        foreach (AdValidator::fields() as $field) {
            if (array_key_exists($field, $input) && self::differs($normalized[$field] ?? null, $stored[$field])) {
                $changed[] = $field; // in AdValidator::fields() order, whatever the form sent
            }
        }

        $result = DB::transaction(function () use ($ad, $userId, $normalized, $changed, $formRowVersion): array {
            $locked = Ad::query()->lockForUpdate()->findOrFail((int) $ad->id);

            // E §8.1 step 1: the form's row_version against the database (E-T22)
            if ($formRowVersion !== (int) $locked->row_version) {
                throw new AdSubmitException(__('ads.errors.stale_form'));
            }

            if ($changed === []) {
                return ['changed' => false, 'reviewed' => false, 'fields' => []]; // step 3 (E-T60)
            }

            // step 2 (content): the gate sees the CHANGED content fields only (E-T25)
            if (in_array('description', $changed, true)) {
                $brand = DB::table('brands')->find((int) $locked->brand_id);
                $model = DB::table('car_models')->find((int) $locked->model_id);
                $violations = app(ModerationGate::class)->contentViolations(new AdDraftData(
                    (string) $normalized['description'],
                    (string) ($locked->title ?? ''),
                    (string) ($brand->name_fa ?? ''),
                    (string) ($model->name_fa ?? ''),
                ));
                if ($violations !== []) {
                    throw new AdValidationException(['description' => implode(' ', $violations)]);
                }
            }

            $reviewed = $locked->status === Ad::STATUS_ACTIVE;
            if ($reviewed) {
                AdEditService::open($locked, $userId, $changed); // step 4: the state BEFORE
            }

            // step 5: apply the changes; row_version advances here for rejected
            // edits — an ACTIVE edit gets its increment from T12 (step 6)
            foreach ($changed as $field) {
                $locked->{$field} = $normalized[$field];
            }
            if (! $reviewed) {
                $locked->row_version += 1;
            }
            $locked->save();

            if ($reviewed) {
                AdEditService::close($locked, $userId, $changed); // steps 6/7: T12 + ad.edited
            }

            return ['changed' => true, 'reviewed' => $reviewed, 'fields' => $changed];
        }, 3);

        if ($result['reviewed']) {
            $fresh = Ad::query()->findOrFail((int) $ad->id);
            AdEditService::announce($fresh, $result['fields'], $userId); // step 8: after commit
        }

        return $result;
    }

    /**
     * The stored values with the form's fields on top — the validation sees
     * the RESULT.
     *
     * @param  array<string, mixed>  $stored
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function merged(array $stored, array $input): array
    {
        return $input + $stored; // the form's values override; the stored ones fill the rest
    }

    private static function differs(mixed $incoming, mixed $stored): bool
    {
        if ($incoming === null || $incoming === '') {
            return $stored !== null && $stored !== '';
        }

        return (string) $incoming !== (string) ($stored ?? '');
    }
}
