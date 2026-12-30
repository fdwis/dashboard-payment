<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Sandbox\SandboxLinkedAccountPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSandboxPasswordChangeAllowed
{
    public function __construct(private readonly SandboxLinkedAccountPolicy $sandboxLinks) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $this->sandboxLinks->isLinked($user)) {
            $message = $this->sandboxLinks->passwordChangeMessage();

            return redirect()
                ->route('account.security')
                ->with('error', $message)
                ->withErrors(['password' => $message]);
        }

        return $next($request);
    }
}
