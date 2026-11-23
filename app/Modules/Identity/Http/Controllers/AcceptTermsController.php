<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Core\Support\TermsService;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\AcceptanceRecorder;
use App\Modules\Identity\Support\TermsSubmission;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;

/**
 * B §6.B1 (B-T27): the re-acceptance step — the user reads the new version
 * and confirms it; the acceptance rows are written atomically with their
 * critical audit logs (B-T22). The posted versions must be exactly the
 * current pending set (B-T20).
 */
final class AcceptTermsController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $pendingDocs = $this->pendingDocsFor($request);

        if ($pendingDocs === []) {
            return redirect('/');
        }

        return view('auth.accept-terms', ['pendingDocs' => $pendingDocs]);
    }

    public function accept(Request $request): RedirectResponse
    {
        $pendingDocs = $this->pendingDocsFor($request);

        if ($pendingDocs === []) {
            return redirect('/');
        }

        $validator = Validator::make($request->all(), ['accept_terms' => ['required', 'accepted']]);
        if ($validator->fails()) {
            return redirect()->route('terms.accept.form')->withErrors($validator);
        }

        // B-T20: the posted versions must be exactly the current pending set
        if (! TermsSubmission::match($request, $pendingDocs)) {
            return redirect()->route('terms.accept.form')->with('error', __('identity.registration.version_changed'));
        }

        try {
            DB::transaction(function () use ($request, $pendingDocs): void {
                /** @var User $user */
                $user = $request->user();
                AcceptanceRecorder::record($request, $user, $pendingDocs);
            }, 3);
        } catch (QueryException|RuntimeException) {
            return redirect()->route('terms.accept.form')->with('error', __('identity.registration.create_failed'));
        }

        return redirect()->intended('/');
    }

    /**
     * Current documents awaiting this user's acceptance.
     *
     * @return array<int, object> terms docs (Core module)
     */
    private function pendingDocsFor(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return TermsService::pendingFor($user)->all();
    }
}
