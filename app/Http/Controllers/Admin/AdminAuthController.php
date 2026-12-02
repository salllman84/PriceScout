<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Security\SessionManagerService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Handles session-based internal team authentication, password reset flows,
 * and self-service profile / password updates under /admin.
 */
class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->is_active) {
            return redirect()->route(Auth::user()->portalHomeRoute());
        }

        return view('admin.auth.login');
    }

    public function login(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = trim((string) $credentials['email']);
        $password = (string) $credentials['password'];
        $remember = $request->boolean('remember');
        $throttleKey = 'admin-login:'.strtolower($email).'|'.$request->ip();

        $candidate = User::query()->where('email', $email)->first();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = max(1, RateLimiter::availableIn($throttleKey));
            $auditLogger->log(
                actor: null,
                action: 'auth.lockout',
                target: $candidate,
                before: null,
                after: [
                    'email' => strtolower($email),
                    'ip' => $request->ip(),
                    'retry_after_seconds' => $seconds,
                ],
                request: $request,
            );

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."]);
        }

        if ($candidate !== null && ! $candidate->is_active && Hash::check($password, $candidate->password)) {
            RateLimiter::hit($throttleKey, 900);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Your admin account has been deactivated. Contact a Super Admin.']);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => true], $remember)) {
            RateLimiter::hit($throttleKey, 900);

            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                $seconds = max(1, RateLimiter::availableIn($throttleKey));
                $auditLogger->log(
                    actor: null,
                    action: 'auth.lockout',
                    target: $candidate,
                    before: null,
                    after: [
                        'email' => strtolower($email),
                        'ip' => $request->ip(),
                        'attempts' => 5,
                        'retry_after_seconds' => $seconds,
                    ],
                    request: $request,
                );

                return back()
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors(['email' => "Too many failed login attempts. Account temporarily locked for {$seconds} seconds."]);
            }

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'The provided credentials do not match our records.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $signedIn */
        $signedIn = Auth::user();
        if ($signedIn->roleProfile()->key() === User::ROLE_MERCHANT) {
            return redirect()->route('partner.overview');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('status', 'You have been signed out.');
    }

    public function showForgotPassword(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    public function showProfile(Request $request, SessionManagerService $sessionManager): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('admin.profile', [
            'user' => $user,
            'sessions' => $sessionManager->activeSessionsForUser($user->id, $request->session()->getId()),
        ]);
    }

    public function revokeOtherSessions(
        Request $request,
        SessionManagerService $sessionManager,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        $revoked = $sessionManager->revokeOtherSessions($user->id, $request->session()->getId());

        $auditLogger->log(
            actor: $user,
            action: 'security.sessions_revoked',
            target: $user,
            before: null,
            after: ['revoked_sessions' => $revoked],
            request: $request,
        );

        return redirect()
            ->route('admin.profile')
            ->with('admin_status', "Signed out {$revoked} other active session(s).");
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $validated = $request->validate($rules);

        $user->name = trim((string) $validated['name']);
        if (! empty($validated['password'])) {
            $user->password = (string) $validated['password'];
        }
        $user->save();

        return redirect()
            ->route('admin.profile')
            ->with('admin_status', 'Your profile has been updated.');
    }
}
