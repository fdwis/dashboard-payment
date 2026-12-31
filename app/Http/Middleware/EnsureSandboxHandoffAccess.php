<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSandboxHandoffAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('dashboard.no_store', true);
        $request->attributes->set('dashboard.referrer_policy', 'no-referrer');

        if (! $this->isSandboxEnvironmentActive()) {
            abort(404);
        }

        $sameSite = strtolower((string) config('session.same_site', 'lax'));

        config([
            'session.domain' => null,
            'session.secure' => $request->isSecure() || (bool) config('session.secure'),
            'session.http_only' => true,
            'session.same_site' => in_array($sameSite, ['lax', 'strict'], true) ? $sameSite : 'lax',
        ]);

        return $next($request);
    }

    private function isSandboxEnvironmentActive(): bool
    {
        $appEnvironment = app()->environment();
        $configEnvironment = (string) config('app.env');

        if ($appEnvironment === 'production' || $configEnvironment === 'production') {
            return false;
        }

        return app()->environment(['sandbox', 'testing'])
            || $configEnvironment === 'sandbox'
            || config('sandbox_environment.environment.is_sandbox') === true;
    }
}
