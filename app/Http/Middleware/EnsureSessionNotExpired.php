<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionNotExpired
{
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $keys = config('dashboard.session.keys', []);
        $lastActivityKey = $keys['last_activity_at'] ?? 'auth.last_activity_at';
        $fullLoginKey = $keys['full_login_at'] ?? 'auth.full_login_at';
        $mfaPendingKey = $keys['mfa_pending'] ?? 'auth.mfa_pending';

        if (! $request->user() && ! $session->has($mfaPendingKey)) {
            return $next($request);
        }

        $now = now();
        $lastActivity = $session->get($lastActivityKey);
        $fullLoginAt = $session->get($fullLoginKey);

        if (is_string($lastActivity) && $lastActivity !== '') {
            $lastActivityAt = Carbon::parse($lastActivity);
            $idleMinutes = (int) config('dashboard.session.idle_timeout_minutes', 30);

            if ($now->greaterThanOrEqualTo($lastActivityAt->copy()->addMinutes($idleMinutes))) {
                return $this->expire($request);
            }
        }

        if (is_string($fullLoginAt) && $fullLoginAt !== '') {
            $fullLoginTime = Carbon::parse($fullLoginAt);
            $absoluteMinutes = (int) config('dashboard.session.absolute_timeout_minutes', 480);

            if ($now->greaterThanOrEqualTo($fullLoginTime->copy()->addMinutes($absoluteMinutes))) {
                return $this->expire($request);
            }
        }

        $session->put($lastActivityKey, $now->toIso8601String());

        return $next($request);
    }

    private function expire(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $redirect = Route::has('login')
            ? redirect()->route('login')
            : redirect('/login');

        return $redirect->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
    }
}
