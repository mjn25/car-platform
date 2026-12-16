<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\AdCardResource;
use App\Modules\Ads\Support\AdPublicListing;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * DS-03 (design-system step 3, the home) — the latest active ads with
 * the same §13.3-safe filter subset as the listing (brand/condition/price),
 * the condition counts for the segmented toggle and the active brands for
 * the chips row. Non-active states can never appear (AdPublicListing).
 */
final class PublicHomeController extends Controller
{
    public function index(Request $request): ViewContract
    {
        $filters = $request->only(['brand', 'condition', 'price_min', 'price_max']);

        $cards = AdPublicListing::query($filters)
            ->limit(8)
            ->get()
            ->map(static fn ($ad): array => AdCardResource::from($ad))
            ->all();

        $counts = [
            'all' => AdPublicListing::query()->count(),
            'zero' => AdPublicListing::query(['condition' => 'zero'])->count(),
            'used' => AdPublicListing::query(['condition' => 'used'])->count(),
        ];

        $brands = DB::table('brands')
            ->where('is_active', true)
            ->limit(8)
            ->get(['slug', 'name_fa']);

        // US-ADM-03 (the owner wireframe): the SIX car categories of the hero —
        // the six leading active brands as tiles, Gemini-style
        $categories = DB::table('brands')
            ->where('is_active', true)
            ->orderBy('id')
            ->limit(6)
            ->get(['slug', 'name_fa', 'name_en']);

        return view('public.home', [
            'cards' => $cards,
            'counts' => $counts,
            'brands' => $brands,
            'categories' => $categories,
            'filters' => $filters,
            'activeFilters' => count(array_filter($filters, static fn ($value): bool => $value !== null && $value !== '')),
        ]);
    }
}
