<?php

namespace App\Http\Middleware;

use App\Auth\GatewayUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGatewayUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = auth()->guard('web');
        $authenticatedUser = $guard->user();

        if (! $authenticatedUser instanceof GatewayUser) {
            return redirect()->route('login');
        }

        $user = GatewayUser::query()
            ->select(['id', 'name', 'email', 'password', 'role', 'status'])
            ->find($authenticatedUser->getAuthIdentifier());

        if ($user === null || $user->status !== 'active') {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $guard->setUser($user);

        return $next($request);
    }
}
