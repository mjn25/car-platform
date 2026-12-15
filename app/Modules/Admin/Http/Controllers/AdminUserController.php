<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Models\AdminNote;
use App\Modules\Admin\Support\Reauth;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\AuditQuery;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Phone;
use App\Modules\Core\Support\Settings\Settings;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Contracts\UserRecord;
use App\Modules\Identity\Support\AdminUserCreation;
use App\Modules\Identity\Support\UserAdminQuery;
use App\Modules\Identity\Support\UserAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * C §10.3 (C5): user list and user file — read paths go through Identity's
 * UserAdminQuery (module C never touches Identity models). Phones are MASKED
 * in lists; the full number needs users.view_phone and logs
 * admin.viewed_user (critical). A full-phone SEARCH is logged too. The
 * timeline (users.view_timeline) shows audit rows WITHOUT IP/UA and logs
 * admin.viewed_user_timeline. Internal notes (notes.write) are append-only
 * and never shown to end users.
 *
 * US-ADM-02: an admin with users.create opens an account for someone who
 * cannot run the OTP flow — the write rides Identity's AdminUserCreation
 * (one transaction, verified phone, critical audit).
 */
final class AdminUserController extends Controller
{
    private const PER_PAGE = 25;

    /** US-ADM-02: the manual account creation form. */
    public function create(Request $request): View
    {
        return view('admin.users.create', [
            'types' => __('identity.registration.types'),
            'cities' => DB::table('cities')->where('is_active', true)->orderBy('id')->get(['id', 'name_fa']),
        ]);
    }

    /** US-ADM-02: store the manually created account. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'type' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:80'],
            'business_name' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:300'],
            'city_id' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $result = AdminUserCreation::create((int) $this->admin($request)->id, $validated);
        } catch (RuntimeException $e) {
            // the message key of Identity's admin_create lang section
            return back()->withInput()->with('error', __($e->getMessage()));
        }

        return redirect()
            ->route('admin.users.file', ['publicId' => $result['user']->public_id])
            ->with('status', __('admin.users.create.created'));
    }

    public function index(Request $request): View
    {
        $filters = [
            'type' => (string) $request->query('type', ''),
            'status' => (string) $request->query('status', ''),
            'verified' => (string) $request->query('verified', ''),
            'search' => trim((string) $request->query('search', '')),
        ];

        $page = max(1, (int) $request->query('page', '1'));
        $result = UserAdminQuery::search($filters, self::PER_PAGE, $page);
        $pages = (int) max(1, ceil($result['total'] / self::PER_PAGE));

        // a full-phone search effectively views that user's number → log it
        if ($filters['search'] !== '' && UserAdminQuery::isFullPhoneSearch($filters['search']) && $result['rows'] !== []) {
            AuditLogger::record(
                'admin.viewed_user',
                Actor::admin((int) $this->admin($request)->id),
                Subject::make('user', $result['rows'][0]->id),
                [],
                true
            );
        }

        return view('admin.users', [
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'filters' => $filters,
            'types' => UserAdminQuery::TYPES,
            'statuses' => UserAdminQuery::STATUSES,
        ]);
    }

    public function file(Request $request, string $publicId): View
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        return view('admin.user-file', [
            'user' => $record,
            'maskedPhone' => Phone::mask($record->phone),
            'acceptances' => UserAdminQuery::acceptances($record->id),
            'sessions' => UserAdminQuery::sessions($record->id),
            'notes' => AdminNote::where('subject_type', AdminNote::SUBJECT_USER)->where('subject_id', $record->id)->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    /** C §11.4: operational timeline — NO IP/UA, logs each view. */
    public function timeline(Request $request, string $publicId): View
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        $events = AuditQuery::latest([
            'subject_type' => 'user',
            'subject_id' => $record->id,
        ], 100);

        AuditLogger::record(
            'admin.viewed_user_timeline',
            Actor::admin((int) $this->admin($request)->id),
            Subject::make('user', $record->id),
            [],
            false
        );

        return view('admin.user-timeline', ['user' => $record, 'events' => $events]);
    }

    /** C §10.3: full phone with users.view_phone → critical audit (C-T17). */
    public function phoneReveal(Request $request, string $publicId): View
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        AuditLogger::record(
            'admin.viewed_user',
            Actor::admin((int) $this->admin($request)->id),
            Subject::make('user', $record->id),
            [],
            true
        );

        return view('admin.user-phone', ['user' => $record]);
    }

    /** C §5.5: internal note — append-only, logged, admin-only visibility. */
    public function addNote(Request $request, string $publicId): RedirectResponse
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        $validated = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1000']]);

        AdminNote::create([
            'subject_type' => AdminNote::SUBJECT_USER,
            'subject_id' => $record->id,
            'admin_id' => (int) $this->admin($request)->id,
            'body' => $validated['body'],
            'created_at' => now('UTC'),
        ]);

        AuditLogger::record(
            'admin.note_added',
            Actor::admin((int) $this->admin($request)->id),
            Subject::make('user', $record->id),
            ['subject' => AdminNote::SUBJECT_USER],
            false
        );

        return redirect()->route('admin.users.file', $publicId)->with('status', __('admin.users.note_added'));
    }

    private function record(string $publicId): ?UserRecord
    {
        return app(UserDirectory::class)->findByPublicId($publicId);
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        \assert($admin instanceof Admin);

        return $admin;
    }

    // ---- C §10.3 / B §6.B7: status and type changes ---------------------------

    /** active → suspended (users.suspend, public + internal reason). */
    public function suspend(Request $request, string $publicId): RedirectResponse
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'reason_public' => ['required', 'string', 'max:500'],
        ]);
        $reason = trim($validated['reason']);
        if (mb_strlen($reason) < Settings::REASON_MIN_CHARS) {
            return back()->with('error', __('admin.users.reason_required'));
        }

        try {
            app(UserAdminService::class)->changeStatus(
                (int) $this->admin($request)->id,
                $record,
                'suspended',
                $reason,
                trim($validated['reason_public'])
            );
        } catch (RuntimeException $e) {
            return back()->with('error', __('admin.users.status_rejected').' '.$e->getMessage());
        }

        return redirect()->route('admin.users.file', $publicId)->with('status', __('admin.users.suspended'));
    }

    /** suspended → active (users.suspend) | banned → suspended (users.ban ★ + Re-auth). */
    public function unsuspend(Request $request, string $publicId): RedirectResponse
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $reason = trim($validated['reason']);
        if (mb_strlen($reason) < Settings::REASON_MIN_CHARS) {
            return back()->with('error', __('admin.users.reason_required'));
        }

        $admin = $this->admin($request);
        $target = 'active';
        if ($record->status === 'banned') {
            // banned → suspended is an OWNER transition (B7) with Re-auth
            if (! $admin->can('users.ban') || ! Reauth::passes($request, $admin)) {
                abort(403);
            }
            $target = 'suspended'; // B7: banned goes back to suspended, never straight to active
        }

        try {
            app(UserAdminService::class)->changeStatus(
                (int) $admin->id,
                $record,
                $target,
                $reason,
                ''
            );
        } catch (RuntimeException $e) {
            return back()->with('error', __('admin.users.status_rejected').' '.$e->getMessage());
        }

        return redirect()->route('admin.users.file', $publicId)->with('status', __('admin.users.unsuspended'));
    }

    /** active|suspended → banned (users.ban ★ owner + Re-auth + reason). */
    public function ban(Request $request, string $publicId): RedirectResponse
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'reason_public' => ['required', 'string', 'max:500'],
        ]);
        $reason = trim($validated['reason']);
        if (mb_strlen($reason) < Settings::REASON_MIN_CHARS) {
            return back()->with('error', __('admin.users.reason_required'));
        }

        if (! Reauth::passes($request, $this->admin($request))) {
            return back()->with('error', __('admin.account.reauth_required'));
        }

        try {
            app(UserAdminService::class)->changeStatus(
                (int) $this->admin($request)->id,
                $record,
                'banned',
                $reason,
                trim($validated['reason_public'])
            );
        } catch (RuntimeException $e) {
            return back()->with('error', __('admin.users.status_rejected').' '.$e->getMessage());
        }

        return redirect()->route('admin.users.file', $publicId)->with('status', __('admin.users.banned'));
    }

    /** type change — users.change_type ★ owner + Re-auth + reason. */
    public function changeType(Request $request, string $publicId): RedirectResponse
    {
        $record = $this->record($publicId);
        if ($record === null) {
            abort(404);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:'.implode(',', UserAdminQuery::TYPES)],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $reason = trim($validated['reason']);
        if (mb_strlen($reason) < Settings::REASON_MIN_CHARS) {
            return back()->with('error', __('admin.users.reason_required'));
        }

        if (! Reauth::passes($request, $this->admin($request))) {
            return back()->with('error', __('admin.account.reauth_required'));
        }

        try {
            app(UserAdminService::class)->changeType(
                (int) $this->admin($request)->id,
                $record,
                $validated['type'],
                $reason
            );
        } catch (RuntimeException $e) {
            return back()->with('error', __('admin.users.status_rejected').' '.$e->getMessage());
        }

        return redirect()->route('admin.users.file', $publicId)->with('status', __('admin.users.type_changed'));
    }
}
