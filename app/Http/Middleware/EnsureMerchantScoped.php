<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces strict multi-tenant store isolation on /partner/* routes for
 * MerchantRole accounts (and active Super Admin merchant-preview sessions).
 */
class EnsureMerchantScoped
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('admin.login');
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Your merchant partner account has been deactivated.']);
        }

        $roleProfile = $user->roleProfile();
        if (! $roleProfile->can('partner.overview')) {
            abort(403, 'Access denied. Merchant Partner role required.');
        }

        if ($permission !== null && $permission !== '' && ! $roleProfile->can($permission)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        /** @var Store|null $store */
        $store = $user->scopedStore();
        if ($store === null) {
            abort(403, 'No store is currently assigned to your merchant account.');
        }

        $request->attributes->set('partner_store', $store);
        View::share('partnerStore', $store);

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
