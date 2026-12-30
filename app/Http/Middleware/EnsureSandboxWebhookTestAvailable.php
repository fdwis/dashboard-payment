<?php

namespace App\Http\Middleware;

use App\Support\SandboxEnvironmentGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSandboxWebhookTestAvailable
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! SandboxEnvironmentGate::active()) {
            abort(404);
        }

        return $next($request);
    }
}
