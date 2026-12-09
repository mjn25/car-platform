<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Support\Numbers\FaDigits;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * DS step 3, the card shape: everything the CarCard renders, computed
 * server-side (the year / zero-or-mileage / relative-time meta line has
 * no hydration on the client — PHP is the source of truth). Derived from
 * the same public ad; never exposes owner or contact data.
 */
final class AdCardResource
{
    private function __construct() {}

    /** @return array<string, mixed> */
    public static function from(Ad $ad): array
    {
        $image = $ad->images->first();

        return [
            'id' => (int) $ad->id,
            'slug' => (string) $ad->slug,
            'title' => (string) $ad->title,
            'brand_latin' => $ad->brand_id !== null
                ? strtoupper((string) (DB::table('brands')->find($ad->brand_id)->slug ?? ''))
                : null,
            'year' => $ad->year !== null ? (int) $ad->year : null,
            'condition' => (string) $ad->condition,
            'mileage' => $ad->mileage !== null ? (int) $ad->mileage : null,
            'price_type' => (string) $ad->price_type,
            'price' => $ad->price !== null ? (int) $ad->price : null,
            'sale_type' => (string) $ad->sale_type,
            'thumb' => $image !== null ? ImageStorage::url((string) $image->path_thumb) : null,
            'published_at' => $ad->last_activated_at?->toIso8601String(),
        ];
    }

    /** The meta line: year, zero-or-mileage and the relative time (the doc's exact composition). */
    /** @param  array<string, mixed>  $card */
    public static function meta(array $card): string
    {
        $parts = [];
        $parts[] = $card['year'] !== null ? __('public.row_year').' '.FaDigits::plain((int) $card['year']) : '';
        $parts[] = $card['condition'] === 'zero'
            ? __('public.condition_zero')
            : ($card['mileage'] !== null ? FaDigits::format($card['mileage']).' '.__('public.row_mileage_km') : '');
        if ($card['published_at'] !== null) {
            try {
                $parts[] = Carbon::parse((string) $card['published_at'])->locale('fa')->diffForHumans();
            } catch (\Throwable) {
                $parts[] = '';
            }
        }

        return trim(implode(' · ', array_filter($parts, static fn (string $part): bool => $part !== '')));
    }

    /** @param  array<string, mixed>  $card
     *  @return array<int, array{tone: string, label: string}> */
    public static function badges(array $card): array
    {
        $badges = [];
        if ($card['condition'] === 'zero') {
            $badges[] = ['tone' => 'new', 'label' => __('public.bdg_zero')];
        }
        if ($card['sale_type'] === 'installment') {
            $badges[] = ['tone' => 'teal', 'label' => __('public.bdg_installment')];
        }

        return $badges;
    }
}
