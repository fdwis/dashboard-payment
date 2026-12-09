<?php

namespace App\Http\Middleware;

use App\Auth\GatewayUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGatewayUserHasRole
{
    /**
     * @param  list<string>  $roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('web');

        abort_unless(
            $user instanceof GatewayUser && in_array($user->role, $roles, true),
            Response::HTTP_FORBIDDEN,
        );

        return $next($request);
    }
}
