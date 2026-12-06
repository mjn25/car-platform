<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Identity\Contracts\UserDirectory;

/**
 * E §13.3 (E-T46) — the ONLY shape the public side (module G) may render
 * for an ad: a strict allow-list compared key by key in the test. There is
 * no contact_phone, user_id, admin_note or reject_reason on this object —
 * the phone shows behind the N reveal flow and the reasons stay in the
 * owner's panel and the admin panel.
 */
final class AdPublicResource
{
    private function __construct() {}

    /** @return array<string, mixed> */
    public static function from(Ad $ad): array
    {
        $images = [];
        foreach ($ad->images()->whereNull('deleted_at')->orderBy('position')->get() as $image) {
            $images[] = [
                'original' => ImageStorage::url((string) $image->path_original),
                'medium' => ImageStorage::url((string) $image->path_medium),
                'thumb' => ImageStorage::url((string) $image->path_thumb),
            ];
        }

        $userType = app(UserDirectory::class)->find((int) $ad->user_id)?->type;

        return [
            'id' => (int) $ad->id,
            'title' => $ad->title,
            'slug' => $ad->slug,
            'description' => $ad->description,
            'price' => $ad->price !== null ? (int) $ad->price : null,
            'price_type' => $ad->price_type,
            'sale_type' => $ad->sale_type,
            'down_payment' => $ad->down_payment !== null ? (int) $ad->down_payment : null,
            'installment_count' => $ad->installment_count !== null ? (int) $ad->installment_count : null,
            'installment_amount' => $ad->installment_amount !== null ? (int) $ad->installment_amount : null,
            'brand_id' => $ad->brand_id !== null ? (int) $ad->brand_id : null,
            'model_id' => $ad->model_id !== null ? (int) $ad->model_id : null,
            'trim_id' => $ad->trim_id !== null ? (int) $ad->trim_id : null,
            'year' => $ad->year !== null ? (int) $ad->year : null,
            'condition' => $ad->condition,
            'city_id' => $ad->city_id !== null ? (int) $ad->city_id : null,
            'mileage' => $ad->mileage !== null ? (int) $ad->mileage : null,
            'color_id' => $ad->color_id !== null ? (int) $ad->color_id : null,
            'fuel_type' => $ad->fuel_type,
            'gearbox' => $ad->gearbox,
            'body_condition' => $ad->body_condition,
            'images' => $images,
            'first_published_at' => $ad->first_published_at?->toIso8601String(),
            'last_activated_at' => $ad->last_activated_at?->toIso8601String(),
            'bumped_at' => $ad->bumped_at?->toIso8601String(),
            'user_type' => $userType,
        ];
    }
}
