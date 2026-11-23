<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Models\Admin;
use App\Modules\Admin\Support\AdminAuth;
use App\Modules\Admin\Support\PermissionCatalog;
use App\Modules\Admin\Support\Reauth;
use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Core\Support\Settings\Settings;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * C §10.15 (C14): admin management — owner only (admins.manage is a ★
 * permission). Create (one-time temporary password + must_change_password),
 * role change, disable/enable, 2FA reset, forced logout of sessions. Every
 * mutation requires Re-auth + a reason of at least 10 characters (C §8.1);
 * the owner can never disable or demote themselves and at least one ACTIVE
 * owner must always remain (C-T14).
 */
final class AdminManagementController extends Controller
{
    public function index(Request $request): View
    {
        $admins = Admin::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Admin $admin): array => [
                'model' => $admin,
                'roles' => $admin->roleNames(),
                'sessions' => DB::table('admin_sessions')->where('admin_id', $admin->id)->count(),
            ])
            ->all();

        return view('admin.admins', ['admins' => $admins, 'roles' => PermissionCatalog::SYSTEM_ROLES]);
    }

    public function create(Request $request): View
    {
        return view('admin.admins-create', ['roles' => PermissionCatalog::SYSTEM_ROLES]);
    }

    /** C §10.15: store — temporary password shown exactly ONCE (C-T29). */
    public function store(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190'],
            'role' => ['required', 'string', 'max:64'],
        ]);

        $email = mb_strtolower($data['email']);
        if (Admin::where('email', $email)->exists()) {
            return back()->with('error', __('admin.owner.email_taken'));
        }

        if (! array_key_exists($data['role'], PermissionCatalog::SYSTEM_ROLES)) {
            return back()->with('error', __('admin.management.unknown_role'));
        }

        $actor = $this->admin($request);
        $temporaryPassword = bin2hex(random_bytes(8)); // 16 chars — passes the policy

        $admin = new Admin([
            'name' => $data['name'],
            'email' => $email,
            'password' => $temporaryPassword,
            'status' => Admin::STATUS_ACTIVE,
            'must_change_password' => true,
            'created_by_admin_id' => (int) $actor->id,
        ]);
        $admin->save();
        $admin->assignRole($data['role']);

        AuditLogger::record(
            'admin.created',
            Actor::admin((int) $actor->id),
            Subject::make('admin', (int) $admin->id),
            ['role' => $data['role']],
            true
        );

        return view('admin.admins-created', [
            'admin' => $admin,
            'temporaryPassword' => $temporaryPassword,
        ]);
    }

    /** C §10.15: role change — Re-auth + reason + audit with from/to (C §12). */
    public function changeRole(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $this->admin($request);
        $reason = $this->reason($request);
        $role = (string) $request->input('role');

        if (! array_key_exists($role, PermissionCatalog::SYSTEM_ROLES)) {
            return back()->with('error', __('admin.management.unknown_role'));
        }
        if ((int) $admin->id === (int) $actor->id) {
            return back()->with('error', __('admin.management.self_change_forbidden'));
        }
        if ($admin->isOwner() && $role !== 'owner' && Admin::activeOwnerCount() <= 1) {
            return back()->with('error', __('admin.management.last_owner_protected'));
        }

        $previous = $admin->roleNames()[0] ?? '';
        if ($previous === $role) {
            return back()->with('status', __('admin.management.role_unchanged'));
        }

        $admin->syncRole($role);

        AuditLogger::record(
            'admin.role_changed',
            Actor::admin((int) $actor->id),
            Subject::make('admin', (int) $admin->id),
            ['from' => $previous, 'to' => $role, 'reason' => $reason],
            true
        );

        return redirect()->route('admin.admins')->with('status', __('admin.management.role_changed'));
    }

    /** C §10.15: disable — Re-auth + reason, sessions destroyed (C-T06). */
    public function disable(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $this->admin($request);
        $reason = $this->reason($request);

        if ((int) $admin->id === (int) $actor->id) {
            return back()->with('error', __('admin.management.self_disable_forbidden'));
        }
        if ($admin->isOwner() && Admin::activeOwnerCount() <= 1) {
            return back()->with('error', __('admin.management.last_owner_protected'));
        }

        $admin->status = Admin::STATUS_DISABLED;
        $admin->save();
        AdminAuth::destroyAll((int) $admin->id); // disabled → all sessions gone (C-T06)

        AuditLogger::record(
            'admin.disabled',
            Actor::admin((int) $actor->id),
            Subject::make('admin', (int) $admin->id),
            ['role' => $admin->roleNames()[0] ?? ''],
            true
        );

        return redirect()->route('admin.admins')->with('status', __('admin.management.disabled'));
    }

    public function enable(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $this->admin($request);
        $reason = $this->reason($request);

        $admin->status = Admin::STATUS_ACTIVE;
        $admin->save();

        AuditLogger::record(
            'admin.enabled',
            Actor::admin((int) $actor->id),
            Subject::make('admin', (int) $admin->id),
            ['role' => $admin->roleNames()[0] ?? ''],
            true
        );

        return redirect()->route('admin.admins')->with('status', __('admin.management.enabled'));
    }

    /** C §10.15: 2FA reset — Re-auth + reason; the admin re-enrolls (C §6.5). */
    public function resetTwoFactor(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $this->admin($request);
        $reason = $this->reason($request);

        $admin->two_factor_secret = null;
        $admin->two_factor_confirmed_at = null;
        $admin->two_factor_recovery_codes = null;
        $admin->save();
        AdminAuth::destroyAll((int) $admin->id); // the next login goes through enrollment

        AuditLogger::record(
            'admin.2fa_reset',
            Actor::admin((int) $actor->id),
            Subject::make('admin', (int) $admin->id),
            ['by_admin_id' => (int) $actor->id],
            true
        );

        return redirect()->route('admin.admins')->with('status', __('admin.management.two_factor_reset'));
    }

    /** C §10.15: force sign-out of every session of this admin. */
    public function logoutSessions(Request $request, Admin $admin): RedirectResponse
    {
        $this->reason($request); // still requires the reason gate

        AdminAuth::destroyAll((int) $admin->id);

        return redirect()->route('admin.admins')->with('status', __('admin.management.sessions_destroyed'));
    }

    /** Re-auth gate (C §6.4) + mandatory reason of at least 10 characters. */
    private function reason(Request $request): string
    {
        $actor = $this->admin($request);
        $reason = trim((string) $request->input('reason'));

        if (mb_strlen($reason) < Settings::REASON_MIN_CHARS) {
            throw new HttpResponseException(
                redirect()->back()->with('error', __('admin.management.reason_required'))
            );
        }

        if (! Reauth::passes($request, $actor)) {
            throw new HttpResponseException(
                redirect()->back()->with('error', __('admin.account.reauth_required'))
            );
        }

        return $reason;
    }

    private function admin(Request $request): Admin
    {
        $admin = $request->attributes->get('admin');
        \assert($admin instanceof Admin);

        return $admin;
    }
}
