<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\LoginAttemptService;
use App\Services\Auth\LoginService;
use App\Services\Auth\SecurityEventService;
use App\Support\AccountHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(
        LoginRequest $request,
        LoginService $loginService,
        AuthRateLimiter $rateLimiter,
        LoginAttemptService $attempts,
        SecurityEventService $events,
        AccountHome $accountHome,
    ): Response|RedirectResponse {
        $email = trim((string) $request->validated('email'));
        $password = (string) $request->validated('password');
        $ip = (string) $request->ip();
        $limiterKey = Str::lower($email).'|'.$ip;

        $limitedByAccount = $rateLimiter->tooManyAttempts('login', $limiterKey);
        $limitedByIp = $rateLimiter->tooManyAttempts('login_ip', $ip);

        if ($limitedByAccount || $limitedByIp) {
            $retryAfter = max(
                $rateLimiter->availableIn('login', $limiterKey),
                $rateLimiter->availableIn('login_ip', $ip),
                1,
            );

            $attempts->record($email, null, false, 'rate_limited', $request);
            $events->record('auth.login.rate_limited', null, ['reason' => 'too_many_attempts'], $request);

            return response()
                ->view('auth.login', [
                    'rateLimitMessage' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$retryAfter} detik.",
                ], 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $rateLimiter->hit('login', $limiterKey);
        $rateLimiter->hit('login_ip', $ip);

        $outcome = $loginService->attempt($request, $email, $password);

        if ($outcome === LoginService::OUTCOME_FAILED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password tidak valid.']);
        }

        if ($outcome === LoginService::OUTCOME_UNVERIFIED) {
            return redirect()
                ->route('verification.notice')
                ->with('status', 'Email Anda belum terverifikasi. Silakan verifikasi email terlebih dahulu.');
        }

        if ($outcome === LoginService::OUTCOME_MFA) {
            return redirect()
                ->route('mfa')
                ->with('status', 'Kode OTP telah dikirim ke email Anda.');
        }

        $redirect = $accountHome->redirectFor($request->user());

        return $redirect->with('status', 'Berhasil masuk.');
    }
}
