<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\SecurityEventService;
use App\Support\AccountHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request, AccountHome $accountHome): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return $accountHome->redirectFor($user);
        }

        return view('auth.verify-email', ['user' => $user]);
    }

    public function send(
        Request $request,
        AuthRateLimiter $rateLimiter,
        SecurityEventService $events,
        AccountHome $accountHome,
    ): Response|RedirectResponse {
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return $accountHome->redirectFor($user);
        }

        $limiterKey = $user->id.'|'.($request->ip() ?? '');

        if ($rateLimiter->tooManyAttempts('email_verification_resend', $limiterKey)) {
            $retryAfter = max($rateLimiter->availableIn('email_verification_resend', $limiterKey), 1);

            return response()
                ->view('auth.verify-email', [
                    'user' => $user,
                    'rateLimitMessage' => "Terlalu banyak permintaan verifikasi email. Silakan coba lagi dalam {$retryAfter} detik.",
                ], 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $cooldownKey = 'auth:verify-email-cooldown:'.$user->id;
        $cooldown = max(1, (int) config('dashboard.email_verification.resend_cooldown_seconds', 60));
        $cooldownUntil = Cache::get($cooldownKey);

        if (is_int($cooldownUntil) && $cooldownUntil > now()->timestamp) {
            $remaining = $cooldownUntil - now()->timestamp;

            return redirect()
                ->route('verification.notice')
                ->withErrors(['email' => "Tunggu {$remaining} detik sebelum meminta link verifikasi baru."]);
        }

        $rateLimiter->hit('email_verification_resend', $limiterKey);
        Cache::put($cooldownKey, now()->timestamp + $cooldown, $cooldown);

        $ttlMinutes = max(1, (int) config('dashboard.email_verification.signed_url_ttl_minutes', 60));
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($ttlMinutes),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        Mail::to($user->email)->queue(new VerifyEmailMail(
            recipientName: $user->name,
            verificationUrl: $verificationUrl,
            expiresMinutes: $ttlMinutes,
        ));

        $events->record('auth.email.verification_resent', $user, ['channel' => 'email'], $request);

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Link verifikasi telah dikirim ulang ke email Anda.');
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->find($id);

        if (! $user instanceof User || ! hash_equals(sha1($user->email), $hash)) {
            abort(403);
        }

        if (! $user->isActive() || ! $user->hasValidRoleConfiguration()) {
            abort(403);
        }

        $events = app(SecurityEventService::class);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
            $events->record('auth.email.verified', $user, ['channel' => 'email'], $request);
        }

        if ($request->user() !== null && (int) $request->user()->id === (int) $user->id) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()
            ->route('login')
            ->with('status', 'Email berhasil diverifikasi. Silakan masuk.');
    }
}
