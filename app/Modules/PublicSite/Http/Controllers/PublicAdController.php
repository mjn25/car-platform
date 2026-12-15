<?php

namespace App\Modules\PublicSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\AdCardResource;
use App\Modules\Ads\Support\AdPublicListing;
use App\Modules\Ads\Support\AdPublicResource;
use App\Modules\Blog\Support\BlogPublicQuery;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Module G — the public surface. ONLY active ads exist here (E §13.2): a
 * sold/deleted ad answers 410 (permanent), every other non-active state a
 * TEMPORARY 404 (E-T59 — pending_review must never look gone to crawlers).
 * The canonical URL is `/ads/{id}-{slug}` (E §6.4); any other suffix 301s.
 */
final class PublicAdController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request): ViewContract
    {
        $filters = $request->only(['brand', 'city', 'condition', 'price_min', 'price_max', 'search']);

        $ads = AdPublicListing::query($filters)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $cards = collect($ads->items())
            ->map(static fn ($ad): array => AdCardResource::from($ad))
            ->all();

        $brands = DB::table('brands')
            ->where('is_active', true)
            ->limit(8)
            ->get(['slug', 'name_fa']);

        return view('public.ads.index', ['ads' => $ads, 'cards' => $cards, 'brands' => $brands, 'filters' => $filters]);
    }

    public function show(string $publicId): ViewContract|RedirectResponse|Response
    {
        if (! preg_match('/^(\d+)(?:-([a-z0-9-]*))?$/', $publicId, $matches)) {
            abort(404);
        }

        $ad = AdPublicListing::findForShow((int) $matches[1]);

        if ($ad === null) {
            abort(404);
        }

        if (AdPublicListing::isGone((string) $ad->status) || $ad->trashed()) {
            // permanent: the ad is gone from the world — 410, no content
            return response()
                ->view('public.ads.gone', [], 410)
                ->header('X-Robots-Tag', 'noindex');
        }

        if (! AdPublicListing::isActive((string) $ad->status)) {
            abort(404); // draft/pending/rejected/expired/suspended — TEMPORARY, never 410
        }

        $suffix = $matches[2] ?? '';
        if ((string) $ad->slug !== $suffix) {
            return redirect()->to('/ads/'.$ad->id.'-'.(string) $ad->slug, 301);
        }

        return view('public.ads.show', ['ad' => AdPublicResource::from($ad)]);
    }

    public function sitemap(): Response
    {
        $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        $lines[] = $this->urlEntry(url('/'), now('UTC'));
        $lines[] = $this->urlEntry(url('/ads'), now('UTC'));
        $lines[] = $this->urlEntry(url('/blog'), now('UTC'));
        foreach (AdPublicListing::sitemapRows() as $row) {
            $lastmod = collect([$row->first_published_at, $row->last_activated_at, $row->bumped_at])
                ->filter()
                ->max();
            $lines[] = $this->urlEntry(url('/ads/'.$row->id.'-'.(string) $row->slug), $lastmod);
        }
        // P (US-C-27): the published blog posts ride the same sitemap
        foreach (BlogPublicQuery::sitemapRows() as $row) {
            $lines[] = $this->urlEntry(url('/blog/'.$row['slug']), $row['lastmod']);
        }
        $lines[] = '</urlset>';

        return response(implode("\n", $lines), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /panel\nDisallow: /admin\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function urlEntry(string $location, mixed $lastmod): string
    {
        $stamp = $lastmod instanceof \DateTimeInterface ? $lastmod->format(DATE_W3C) : now('UTC')->format(DATE_W3C);

        return '  <url><loc>'.htmlspecialchars($location, ENT_XML1).'</loc><lastmod>'.$stamp.'</lastmod></url>';
    }
}
