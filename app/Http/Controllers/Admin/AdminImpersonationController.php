<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Allows Super Admins to safely preview either the /admin workspace (Marketer/Editor)
 * or any store's /partner portal (Merchant) while recording immutable audit trail events.
 */
class AdminImpersonationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function start(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in([User::ROLE_MARKETER, User::ROLE_EDITOR, User::ROLE_FULFILLMENT, User::ROLE_MERCHANT])],
            'store_id' => [
                Rule::requiredIf(fn () => $request->input('role') === User::ROLE_MERCHANT),
                'nullable',
                'integer',
                'exists:stores,id',
            ],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $previous = $actor->roleProfile()->key();
        $previousStoreId = $actor->scopedStoreId();
        $targetRole = $validated['role'];
        $targetStoreId = $targetRole === User::ROLE_MERCHANT ? (int) $validated['store_id'] : null;

        $request->session()->put('admin_impersonated_role', $targetRole);
        if ($targetStoreId !== null) {
            $request->session()->put('admin_impersonated_store_id', $targetStoreId);
        } else {
            $request->session()->forget('admin_impersonated_store_id');
        }

        $this->auditLogger->log(
            actor: $actor,
            action: 'role.impersonation_started',
            target: $actor,
            before: ['active_role' => $previous, 'store_id' => $previousStoreId],
            after: ['active_role' => $targetRole, 'store_id' => $targetStoreId],
            request: $request,
        );

        if ($targetRole === User::ROLE_MERCHANT) {
            $storeName = Store::query()->find($targetStoreId)?->name ?? 'Store #'.$targetStoreId;

            return redirect()
                ->route('partner.overview')
                ->with('admin_status', "Now previewing Merchant Portal for {$storeName}.");
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('admin_status', 'Now previewing workspace as '.$actor->roleProfile()->label().'.');
    }

    public function stop(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isSuperAdmin(), 403);

        $previous = $actor->roleProfile()->key();
        $previousStoreId = $actor->scopedStoreId();
        $request->session()->forget(['admin_impersonated_role', 'admin_impersonated_store_id']);

        $this->auditLogger->log(
            actor: $actor,
            action: 'role.impersonation_stopped',
            target: $actor,
            before: ['active_role' => $previous, 'store_id' => $previousStoreId],
            after: ['active_role' => $actor->baseRoleProfile()->key(), 'store_id' => $actor->store_id],
            request: $request,
        );

        return redirect()
            ->route('admin.dashboard')
            ->with('admin_status', 'Exited role preview. Restored full Super Admin access.');
    }
}
