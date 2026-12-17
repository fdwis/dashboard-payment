<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureFullLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $keys = config('dashboard.session.keys', []);
        $fullLoginKey = $keys['full_login_at'] ?? 'auth.full_login_at';
        $mfaPendingKey = $keys['mfa_pending'] ?? 'auth.mfa_pending';

        if (! $user) {
            $redirect = Route::has('login')
                ? redirect()->route('login')
                : redirect('/login');

            return $redirect;
        }

        if (! $user->isActive() || ! $user->hasValidRoleConfiguration()) {
            return $this->terminateSession($request);
        }

        if ($user->email_verified_at === null) {
            return Route::has('verification.notice')
                ? redirect()->route('verification.notice')
                : redirect('/email/verify');
        }

        if ($request->session()->has($mfaPendingKey) || ! $request->session()->has($fullLoginKey)) {
            return Route::has('mfa')
                ? redirect()->route('mfa')
                : redirect('/mfa');
        }

        return $next($request);
    }

    private function terminateSession(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $redirect = Route::has('login')
            ? redirect()->route('login')
            : redirect('/login');

        return $redirect->with('error', 'Akun Anda tidak dapat diakses. Silakan hubungi administrator.');
    }
}
