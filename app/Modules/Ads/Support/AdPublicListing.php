<?php

namespace App\Modules\Ads\Support;

use App\Modules\Ads\Models\Ad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Module G — the query behind the PUBLIC listing and the sitemap: only
 * active ads, ordered by the bump ladder (bumped first, then activation,
 * then id) with the §13.3-safe filters (brand/city slug, condition, price
 * range). Non-active states can never appear through this query.
 */
final class AdPublicListing
{
    private function __construct() {}

    /** E §13.2 (G): only these two states are PERMANENTLY gone (410). */
    public static function isGone(string $status): bool
    {
        return in_array($status, [Ad::STATUS_SOLD, Ad::STATUS_DELETED], true);
    }

    /** E §13.2 (G): the one and only publicly visible state. */
    public static function isActive(string $status): bool
    {
        return $status === Ad::STATUS_ACTIVE;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Ad>
     */
    public static function query(array $filters = [])
    {
        $query = Ad::query()->public()->with(['images' => static function ($images): void {
            $images->whereNull('deleted_at')->orderBy('position');
        }]);

        if (is_string($filters['brand'] ?? null) && $filters['brand'] !== '') {
            $query->whereIn('brand_id', static fn ($sub) => $sub->select('id')
                ->from('brands')->where('slug', (string) $filters['brand'])->where('is_active', true));
        }
        if (is_string($filters['city'] ?? null) && $filters['city'] !== '') {
            $query->whereIn('city_id', static fn ($sub) => $sub->select('id')
                ->from('cities')->where('slug', (string) $filters['city'])->where('is_active', true));
        }
        if (is_string($filters['condition'] ?? null) && in_array($filters['condition'], ['used', 'zero'], true)) {
            $query->where('condition', (string) $filters['condition']);
        }
        // US-ADM-03 (the owner wireframe): the free-text title search of the
        // home hero — escaped, matched against the title and the slug
        if (is_string($filters['search'] ?? null) && trim($filters['search']) !== '') {
            $term = str_replace(['%', '_'], ['\%', '\_'], trim((string) $filters['search']));
            $query->where(static fn ($w) => $w->where('title', 'like', '%'.$term.'%')
                ->orWhere('slug', 'like', '%'.$term.'%'));
        }
        if (is_numeric($filters['price_min'] ?? null)) {
            $query->where('price', '>=', (int) $filters['price_min']);
        }
        if (is_numeric($filters['price_max'] ?? null)) {
            $query->where('price', '<=', (int) $filters['price_max']);
        }

        return $query
            ->orderByRaw('bumped_at IS NULL asc')
            ->orderByDesc('bumped_at')
            ->orderByDesc('last_activated_at')
            ->orderByDesc('id');
    }

    /** Any-state lookup for the G detail page (withTrashed + eager images). */
    public static function findForShow(int $id): ?Ad
    {
        return Ad::query()->withTrashed()->with(['images' => static function ($images): void {
            $images->whereNull('deleted_at')->orderBy('position');
        }])->find($id);
    }

    /** @return Collection<int, Ad> the light rows for the sitemap (id, slug, lastmod) */
    public static function sitemapRows(): Collection
    {
        return Ad::query()->public()
            ->orderByDesc('last_activated_at')
            ->get(['id', 'slug', 'first_published_at', 'last_activated_at', 'bumped_at']);
    }
}
