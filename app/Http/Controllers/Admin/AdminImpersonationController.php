<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Allows Super Admins to safely preview the /admin workspace under Marketer or
 * Editor permissions while recording immutable audit trail start/stop events.
 */
class AdminImpersonationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function start(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([User::ROLE_MARKETER, User::ROLE_EDITOR])],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $previous = $actor->roleProfile()->key();
        $targetRole = $validated['role'];

        $request->session()->put('admin_impersonated_role', $targetRole);

        $this->auditLogger->log(
            actor: $actor,
            action: 'role.impersonation_started',
            target: $actor,
            before: ['active_role' => $previous],
            after: ['active_role' => $targetRole],
            request: $request,
        );

        return redirect()
            ->route('admin.dashboard')
            ->with('admin_status', 'Now previewing workspace as '.$actor->roleProfile()->label().'.');
    }

    public function stop(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isSuperAdmin(), 403);

        $previous = $actor->roleProfile()->key();
        $request->session()->forget('admin_impersonated_role');

        $this->auditLogger->log(
            actor: $actor,
            action: 'role.impersonation_stopped',
            target: $actor,
            before: ['active_role' => $previous],
            after: ['active_role' => $actor->baseRoleProfile()->key()],
            request: $request,
        );

        return redirect()
            ->route('admin.dashboard')
            ->with('admin_status', 'Exited role preview. Restored full Super Admin access.');
    }
}
