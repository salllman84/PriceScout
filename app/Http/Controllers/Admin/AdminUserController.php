<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin team management for internal Admin, Marketer, and Editor accounts.
 */
class AdminUserController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
    {
        $users = User::query()
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 0 WHEN 'marketer' THEN 1 ELSE 2 END ASC")
            ->orderBy('name')
            ->get();

        return view('admin.users', [
            'users' => $users,
            'roles' => User::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
        ]);

        $created = User::query()->create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
            'role' => $validated['role'],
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
                'is_active' => true,
            ],
            request: $request,
        );

        return redirect()
            ->route('admin.users.index')
            ->with('admin_status', 'Created internal team member '.$created->email.'.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
        ]);

        if ($request->user()?->id === $user->id && $validated['role'] !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors(['role' => 'You cannot demote your own Super Admin account.']);
        }

        $before = ['role' => $user->role];
        $user->update(['role' => $validated['role']]);

        $this->auditLogger->log(
            actor: $request->user(),
            action: 'user.role_updated',
            target: $user,
            before: $before,
            after: ['role' => $user->role],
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
}
