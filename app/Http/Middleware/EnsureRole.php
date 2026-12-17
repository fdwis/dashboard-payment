<?php

namespace App\Http\Middleware;

use App\Support\RoleMatrix;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function __construct(private readonly RoleMatrix $roleMatrix) {}

    public function handle(Request $request, Closure $next, string ...$capabilities): Response
    {
        if ($capabilities === []) {
            abort(403);
        }

        $user = $request->user();

        foreach ($capabilities as $capability) {
            if (! $this->roleMatrix->allows($user, $capability)) {
                abort(403);
            }
        }

        return $next($request);
    }
}
