<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Packages\Support\EntitlementService;
use Illuminate\Support\Facades\DB;

/**
 * E §13.3 (E-T46) — the ONLY shape the public side (module G) may render
 * for an ad: a strict allow-list compared key by key in the test. There is
 * no contact_phone, user_id, admin_note or reject_reason on this object —
 * the phone shows behind the N reveal flow and the reasons stay in the
 * owner's panel and the admin panel. The seller is an object with the
 * public identity only, and images expose medium/thumb (never original).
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
                'medium' => ImageStorage::url((string) $image->path_medium),
                'thumb' => ImageStorage::url((string) $image->path_thumb),
            ];
        }

        $seller = app(UserDirectory::class)->find((int) $ad->user_id);
        $displayName = $seller === null ? null : ($seller->type === 'dealer' && $seller->businessName !== null
            ? $seller->businessName
            : $seller->name);
        $entitlements = EntitlementService::publicForAds([(int) $ad->id])[(int) $ad->id]
            ?? ['badges' => [], 'pinned' => false];

        return [
            'id' => (int) $ad->id,
            'slug' => $ad->slug,
            'title' => $ad->title,
            'description' => $ad->description,
            'brand' => $ad->brand_id !== null ? self::nameOf('brands', (int) $ad->brand_id) : null,
            'model' => $ad->model_id !== null ? self::nameOf('car_models', (int) $ad->model_id) : null,
            'trim' => $ad->trim_id !== null ? self::nameOf('trims', (int) $ad->trim_id) : null,
            'year' => $ad->year !== null ? (int) $ad->year : null,
            'year_calendar' => $ad->year_calendar,
            'condition' => $ad->condition,
            'city' => $ad->city_id !== null ? self::nameOf('cities', (int) $ad->city_id) : null,
            'mileage' => $ad->mileage !== null ? (int) $ad->mileage : null,
            'color' => $ad->color_id !== null ? self::nameOf('colors', (int) $ad->color_id) : null,
            'fuel_type' => $ad->fuel_type,
            'gearbox' => $ad->gearbox,
            'body_condition' => $ad->body_condition,
            'sale_type' => $ad->sale_type,
            'price_type' => $ad->price_type,
            'price' => $ad->price !== null ? (int) $ad->price : null,
            'down_payment' => $ad->down_payment !== null ? (int) $ad->down_payment : null,
            'installment_count' => $ad->installment_count !== null ? (int) $ad->installment_count : null,
            'installment_amount' => $ad->installment_amount !== null ? (int) $ad->installment_amount : null,
            'images' => $images,
            // M §7.2 (M-T17): the package surface is ONLY badges/pinned — never
            // price/order data; green_badge is distinct from the I verification
            'badges' => $entitlements['badges'],
            'pinned' => $entitlements['pinned'],
            'first_published_at' => $ad->first_published_at?->toIso8601String(),
            'last_activated_at' => $ad->last_activated_at?->toIso8601String(),
            'bumped_at' => $ad->bumped_at?->toIso8601String(),
            'seller' => [
                'public_id' => $seller?->publicId,
                'type' => $seller?->type,
                'display_name' => $displayName,
                'is_verified' => $seller !== null && $seller->verificationStatus === 'approved',
            ],
        ];
    }

    /** E §2 catalog display names, resolved by table (models stay per-module). */
    private static function nameOf(string $table, int $id): ?string
    {
        $row = (array) DB::table($table)->find($id);

        return isset($row['name_fa']) ? (string) $row['name_fa'] : null;
    }
}
