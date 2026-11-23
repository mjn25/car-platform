<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\Normalizer;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Core\Support\TehranClock;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\Jalalian;

/**
 * E §7: field validation. ALL inputs are normalized first (A §3). Soft
 * checks (draft save) verify only type/format of PROVIDED fields; the FULL
 * check runs exclusively at submit (E §6.3). Cross-field rules per the
 * table: zero ⇒ mileage 0 + no body condition; call ⇒ no price; fixed ⇒
 * price required; installment ⇒ down_payment required and < price; cash ⇒
 * no down_payment; cash+installment simultaneously is impossible by design.
 */
final class AdValidator
{
    private const FIELDS = [
        'brand_id', 'model_id', 'trim_id', 'year', 'year_calendar', 'condition',
        'city_id', 'mileage', 'color_id', 'fuel_type', 'gearbox', 'body_condition',
        'sale_type', 'price_type', 'price', 'down_payment', 'installment_count',
        'installment_amount', 'description',
    ];

    /** The user-editable ad fields (E §4.1 minus system/status columns). */
    /** @return list<string> The user-editable ad fields (E 4.1 minus system/status columns). */
    /** @return list<string> The user-editable ad fields (E §4.1 minus system/status columns). */
    public static function fields(): array
    {
        return self::FIELDS;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: array<string, string>, 1: list<string>, 2: array<string, mixed>} [errors, warnings, normalized data]
     */
    public static function checkFull(array $input): array
    {
        $data = self::normalize($input);
        $errors = [];
        $warnings = [];

        // ---- catalog references ----
        $brandId = $data['brand_id'] ?? null;
        $brand = $brandId !== null && is_numeric($brandId)
            ? DB::table('brands')->where('id', (int) $brandId)->first()
            : null;
        if ($brand === null || ! $brand->is_active) {
            $errors['brand_id'] = __('ads.validation.brand_required');
        }

        $modelId = $data['model_id'] ?? null;
        $model = $modelId !== null && is_numeric($modelId)
            ? DB::table('car_models')->where('id', (int) $modelId)->first()
            : null;
        if ($model === null || ! $model->is_active) {
            $errors['model_id'] = __('ads.validation.model_required');
        } elseif ($brand !== null && (int) $model->brand_id !== (int) $brand->id) {
            $errors['model_id'] = __('ads.validation.model_mismatch');
        }

        if (($data['trim_id'] ?? null) !== null && $data['trim_id'] !== '') {
            $trim = DB::table('trims')->where('id', (int) $data['trim_id'])->first();
            if ($trim === null || ! $trim->is_active || ($model !== null && (int) $trim->model_id !== (int) $model->id)) {
                $errors['trim_id'] = __('ads.validation.trim_mismatch');
            }
        } else {
            $data['trim_id'] = null;
        }

        // ---- year + calendar ----
        $calendar = $data['year_calendar'] ?? null;
        if (! in_array($calendar, Ad::CALENDARS, true)) {
            $errors['year_calendar'] = __('ads.validation.calendar_invalid');
        } else {
            $year = $data['year'] ?? null;
            $currentJalali = Jalalian::fromDateTime(TehranClock::now())->getYear();
            $currentGregorian = (int) TehranClock::now()->format('Y');
            $bounds = $calendar === 'jalali' ? [1340, $currentJalali + 1] : [1960, $currentGregorian + 1];
            if (! is_int($year) || $year < $bounds[0] || $year > $bounds[1]) {
                $errors['year'] = __('ads.validation.year_invalid');
            } elseif ($model !== null && $model->year_from !== null && $model->year_to !== null
                && ((int) $model->year_from > $year || (int) $model->year_to < $year)) {
                $warnings[] = 'year_outside_model_range'; // soft → informs F (→ review)
            }
        }

        // ---- condition / mileage / body ----
        $condition = $data['condition'] ?? null;
        if (! in_array($condition, Ad::CONDITIONS, true)) {
            $errors['condition'] = __('ads.validation.condition_invalid');
        }

        $maxMileage = (int) Settings::get('ads.mileage.max');
        if ($condition === 'zero') {
            $data['mileage'] = 0;      // E-T09
            $data['body_condition'] = null;
        } elseif ($condition === 'used') {
            $mileage = $data['mileage'] ?? null;
            if ($mileage !== null && (! is_int($mileage) || $mileage < 0 || $mileage > $maxMileage)) {
                $errors['mileage'] = __('ads.validation.mileage_invalid', ['max' => $maxMileage]);
            }
            $body = $data['body_condition'] ?? null;
            if ($body === null || $body === '') {
                $errors['body_condition'] = __('ads.validation.body_required');
            } elseif (! in_array($body, Ad::BODY_CONDITIONS, true)) {
                $errors['body_condition'] = __('ads.validation.body_invalid');
            }
        }

        // ---- city / color ----
        $cityId = $data['city_id'] ?? null;
        $city = $cityId !== null && is_numeric($cityId)
            ? DB::table('cities')->where('id', (int) $cityId)->first()
            : null;
        if ($city === null || ! $city->is_active) {
            $errors['city_id'] = __('ads.validation.city_required');
        }

        if (($data['color_id'] ?? null) !== null && $data['color_id'] !== '') {
            $color = DB::table('colors')->where('id', (int) $data['color_id'])->first();
            if ($color === null || ! $color->is_active) {
                $errors['color_id'] = __('ads.validation.color_invalid');
            }
        } else {
            $data['color_id'] = null;
        }

        // ---- fuel / gearbox ----
        if (! in_array($data['fuel_type'] ?? null, Ad::FUEL_TYPES, true)) {
            $errors['fuel_type'] = __('ads.validation.fuel_invalid');
        }
        if (! in_array($data['gearbox'] ?? null, Ad::GEARBOXES, true)) {
            $errors['gearbox'] = __('ads.validation.gearbox_invalid');
        }

        // ---- sale/price rules ----
        $saleType = $data['sale_type'] ?? null;
        if (! in_array($saleType, Ad::SALE_TYPES, true)) {
            $errors['sale_type'] = __('ads.validation.sale_invalid');
        }
        $priceType = $data['price_type'] ?? null;
        if (! in_array($priceType, Ad::PRICE_TYPES, true)) {
            $errors['price_type'] = __('ads.validation.price_type_invalid');
        }

        $price = $data['price'] ?? null;
        $min = (int) Settings::get('ads.price.min');
        $max = (int) Settings::get('ads.price.max');
        if ($priceType === 'call') {
            if ($price !== null) {
                $errors['price'] = __('ads.validation.price_call_empty');
            }
        } elseif ($priceType === 'fixed' && $price === null) {
            $errors['price'] = __('ads.validation.price_required');
        }
        if ($price !== null && is_int($price) && ($price < $min || $price > $max)) {
            $errors['price'] = __('ads.validation.price_bounds');
        }

        $down = $data['down_payment'] ?? null;
        if ($saleType === 'installment') {
            if ($down === null || ! is_int($down) || $down <= 0) {
                $errors['down_payment'] = __('ads.validation.down_payment_invalid');
            } elseif ($price !== null && is_int($price) && $down >= $price) {
                $errors['down_payment'] = __('ads.validation.down_payment_invalid');
            }
            $count = $data['installment_count'] ?? null;
            if ($count !== null && (! is_int($count) || $count <= 0 || $count > 120)) {
                $errors['installment_count'] = __('ads.validation.installment_invalid');
            }
            $amount = $data['installment_amount'] ?? null;
            if ($amount !== null && (! is_int($amount) || $amount <= 0)) {
                $errors['installment_amount'] = __('ads.validation.installment_invalid');
            }
        } elseif ($saleType === 'cash' && $down !== null) {
            $errors['down_payment'] = __('ads.validation.down_payment_invalid');
        }
        if ($saleType !== 'installment') {
            $data['installment_count'] = null;
            $data['installment_amount'] = null;
        }
        if ($saleType === 'cash') {
            $data['down_payment'] = null;
        }
        if ($priceType === 'call') {
            $data['price'] = null;
        }

        // ---- description ----
        $description = (string) ($data['description'] ?? '');
        $minChars = (int) Settings::get('ads.description.min_chars');
        $maxChars = (int) Settings::get('ads.description.max_chars');
        $length = mb_strlen($description);
        if ($length < $minChars || $length > $maxChars) {
            $errors['description'] = __('ads.validation.description_length', ['min' => $minChars, 'max' => $maxChars]);
        }

        return [$errors, $warnings, $data];
    }

    /**
     * Soft checks for the DRAFT save (E §6.3): only type/format of the
     * provided fields — missing fields are fine.
     *
     * @param  array<string, mixed>  $input
     * @return array{0: array<string, string>, 1: array<string, mixed>} [errors, normalized data]
     */
    public static function checkSoft(array $input): array
    {
        $data = self::normalize($input);
        $errors = [];

        if (isset($data['year']) && (! is_int($data['year']) || $data['year'] <= 0 || $data['year'] > 9999)) {
            $errors['year'] = __('ads.validation.year_invalid');
        }
        if (isset($data['mileage']) && (! is_int($data['mileage']) || $data['mileage'] < 0)) {
            $errors['mileage'] = __('ads.validation.mileage_invalid', ['max' => (int) Settings::get('ads.mileage.max')]);
        }
        foreach (['price', 'down_payment', 'installment_amount'] as $moneyField) {
            if (isset($data[$moneyField]) && (! is_int($data[$moneyField]) || $data[$moneyField] < 0)) {
                $errors[$moneyField] = __('ads.validation.number_invalid');
            }
        }
        if (isset($data['installment_count']) && (! is_int($data['installment_count']) || $data['installment_count'] > 120)) {
            $errors['installment_count'] = __('ads.validation.installment_invalid');
        }
        foreach (['condition' => Ad::CONDITIONS, 'year_calendar' => Ad::CALENDARS, 'fuel_type' => Ad::FUEL_TYPES,
            'gearbox' => Ad::GEARBOXES, 'body_condition' => Ad::BODY_CONDITIONS, 'sale_type' => Ad::SALE_TYPES,
            'price_type' => Ad::PRICE_TYPES] as $field => $allowed) {
            if (isset($data[$field]) && ! in_array($data[$field], $allowed, true)) {
                $errors[$field] = __('ads.validation.enum_invalid');
            }
        }

        return [$errors, $data];
    }

    /**
     * E §7: normalize ALL inputs before validation — digits, letters (/),
     * whitespace, HTML stripped, control chars/emoji removed.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        $data = [];
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $input)) {
                continue;
            }
            $value = $input[$field];
            if (in_array($field, ['year', 'mileage', 'price', 'down_payment', 'installment_count', 'installment_amount'], true)) {
                $data[$field] = $value === null || $value === '' ? null : Normalizer::number((string) $value);
            } elseif ($field === 'description') {
                $text = strip_tags((string) $value);
                $text = (string) preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}]/u', '', $text);
                $text = (string) preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}]/u', '', $text); // emoji
                $data[$field] = Normalizer::whitespace(Normalizer::letters(Normalizer::digits($text)));
            } elseif (is_string($value)) {
                $data[$field] = Normalizer::digits(trim($value));
            } else {
                $data[$field] = $value;
            }
        }

        return $data;
    }
}
