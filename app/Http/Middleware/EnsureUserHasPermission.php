<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces active internal authentication and polymorphic RBAC permissions
 * (respecting active Super Admin role preview sessions) on /admin routes.
 */
class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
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
                ->withErrors(['email' => 'Your admin account has been deactivated.']);
        }

        $roleProfile = $user->roleProfile();

        if ($roleProfile->key() === 'merchant') {
            abort(403, 'Merchant accounts are restricted to the /partner portal.');
        }

        if ($permissions !== [] && ! $roleProfile->canAny($permissions)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
