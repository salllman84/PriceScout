<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects internal /ops founder routes via constant-time HTTP Basic Auth
 * credentials sourced from .env (`OPS_USERNAME` / `OPS_PASSWORD`).
 */
class OpsBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedUser = (string) config('services.ops.username', '');
        $expectedPass = (string) config('services.ops.password', '');

        // Never expose /ops if credentials have not been explicitly configured.
        if ($expectedUser === '' || $expectedPass === '') {
            abort(404);
        }

        $providedUser = (string) ($request->getUser() ?? '');
        $providedPass = (string) ($request->getPassword() ?? '');

        if (! hash_equals($expectedUser, $providedUser) || ! hash_equals($expectedPass, $providedPass)) {
            return response('Unauthorized', 401, [
                'WWW-Authenticate' => 'Basic realm="PriceScout Ops"',
                'X-Robots-Tag' => 'noindex, nofollow',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
