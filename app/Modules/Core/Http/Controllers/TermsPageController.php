<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\TermsDocument;
use App\Modules\Core\Support\TermsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * A §6/B §5 (B-T27): public pages for the current terms/privacy version.
 * /terms (and /privacy) redirect to the current version's URL; a version
 * page renders only PUBLISHED documents — drafts and unknown versions 404.
 *
 * The body is limited Markdown (A §6.1): rendered with league/commonmark,
 * raw HTML stripped, unsafe links disabled — never shown as authored.
 * (Explicit per-type methods: route defaults are injected positionally and
 * would swap arguments when a URL parameter is present.)
 */
final class TermsPageController extends Controller
{
    public function showTerms(): RedirectResponse
    {
        return $this->show('terms');
    }

    public function showPrivacy(): RedirectResponse
    {
        return $this->show('privacy');
    }

    public function showTermsVersion(string $version): View
    {
        return $this->showVersion('terms', $version);
    }

    public function showPrivacyVersion(string $version): View
    {
        return $this->showVersion('privacy', $version);
    }

    private function show(string $type): RedirectResponse
    {
        $current = TermsService::current($type);

        if ($current === null) {
            abort(404);
        }

        return redirect()->route($type.'.version', ['version' => $current->version]);
    }

    private function showVersion(string $type, string $version): View
    {
        $doc = TermsDocument::query()
            ->where('type', $type)
            ->where('version', $version)
            ->where('status', TermsDocument::STATUS_PUBLISHED)
            ->first();

        if ($doc === null) {
            abort(404);
        }

        return view('terms.page', [
            'doc' => $doc,
            'body' => Str::markdown((string) $doc->body, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]),
        ]);
    }
}
