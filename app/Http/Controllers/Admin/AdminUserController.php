<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin team management for internal Admin, Marketer, and Editor accounts.
 */
class AdminUserController extends Controller
{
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

        User::query()->create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('admin_status', 'Created internal team member '.$validated['email'].'.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLES))],
        ]);

        if ($request->user()?->id === $user->id && $validated['role'] !== User::ROLE_SUPER_ADMIN) {
            return back()->withErrors(['role' => 'You cannot demote your own Super Admin account.']);
        }

        $user->update(['role' => $validated['role']]);

        return back()->with('admin_status', "Updated role for {$user->email} to {$user->roleLabel()}.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active session.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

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

        return back()->with('admin_status', "Password reset for {$user->email}.");
    }
}
