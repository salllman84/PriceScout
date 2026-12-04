<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Roles\StaffRoleFactory;
use App\Domain\Security\SessionManagerService;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin team & partner management for Admin, Marketer, Editor, and Merchant accounts.
 */
class AdminUserController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
    {
        $users = User::query()
            ->with('store:id,name,slug')
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 0 WHEN 'marketer' THEN 1 WHEN 'editor' THEN 2 WHEN 'fulfillment' THEN 3 WHEN 'merchant' THEN 4 ELSE 5 END ASC")
            ->orderBy('name')
            ->get();

        return view('admin.users', [
            'users' => $users,
            'roles' => StaffRoleFactory::roleOptions(),
            'stores' => Store::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedRoles = array_keys(StaffRoleFactory::roleOptions());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'store_id' => [
                Rule::requiredIf(fn () => $request->input('role') === User::ROLE_MERCHANT),
                'nullable',
                'integer',
                'exists:stores,id',
            ],
        ]);

        $storeId = $validated['role'] === User::ROLE_MERCHANT && ! empty($validated['store_id'])
            ? (int) $validated['store_id']
            : null;

        $created = User::query()->create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
            'role' => $validated['role'],
            'store_id' => $storeId,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'user.created',
            target: $created,
            before: null,
            after: [
                'name' => $created->name,
                'email' => $created->email,
                'role' => $created->role,
                'store_id' => $created->store_id,
                'is_active' => true,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('admin_status', 'Created account '.$created->email.' ('.$created->roleLabel().').');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $allowedRoles = array_keys(StaffRoleFactory::roleOptions());

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'store_id' => [
                Rule::requiredIf(fn () => $request->input('role') === User::ROLE_MERCHANT),
                'nullable',
                'integer',
                'exists:stores,id',
            ],
        ]);

        if ($request->user()?->id === $user->id && $validated['role'] !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors(['role' => 'You cannot demote your own Super Admin account.']);
        }

        $storeId = $validated['role'] === User::ROLE_MERCHANT && ! empty($validated['store_id'])
            ? (int) $validated['store_id']
            : null;

        $before = ['role' => $user->role, 'store_id' => $user->store_id];
        $user->update([
            'role' => $validated['role'],
            'store_id' => $storeId,
        ]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'user.role_updated',
            target: $user,
            before: $before,
            after: ['role' => $user->role, 'store_id' => $user->store_id],
            request: $request,
        );

        return back()->with('admin_status', "Updated role for {$user->email} to {$user->roleLabel()}.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active session.']);
        }

        $before = ['is_active' => (bool) $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'user.toggled',
            target: $user,
            before: $before,
            after: ['is_active' => (bool) $user->is_active],
            request: $request,
        );

        return back()->with(
            'admin_status',
            "{$user->email} marked ".($user->is_active ? 'active' : 'inactive').'.'
        );
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user->update(['password' => (string) $validated['password']]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'user.password_reset',
            target: $user,
            before: null,
            after: ['password_reset' => true, 'email' => $user->email],
            request: $request,
        );

        return back()->with('admin_status', "Password reset for {$user->email}.");
    }

    public function revokeSessions(
        Request $request,
        User $user,
        SessionManagerService $sessionManager,
    ): RedirectResponse {
        $revoked = $sessionManager->revokeAllUserSessions($user->id);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'security.user_sessions_revoked',
            target: $user,
            before: null,
            after: [
                'email' => $user->email,
                'revoked_sessions' => $revoked,
            ],
            request: $request,
        );

        return back()->with('admin_status', "Force-signed out all active sessions for {$user->email} ({$revoked} terminated).");
    }
}
