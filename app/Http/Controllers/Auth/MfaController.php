<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\MfaChallengeService;
use App\Services\Auth\SecurityEventService;
use App\Services\Auth\SessionSecurityService;
use App\Support\AccountHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function __construct(
        private readonly MfaChallengeService $challenges,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly AuthRateLimiter $rateLimiter,
        private readonly SecurityEventService $events,
        private readonly AccountHome $accountHome,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            if ($request->user() !== null && $request->session()->has($this->fullLoginKey())) {
                return $this->accountHome->redirectFor($request->user());
            }

            return redirect()->route('login');
        }

        return $this->mfaView($request, $user);
    }

    public function verify(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi OTP tidak valid. Silakan masuk kembali.');
        }

        $limiterKey = $this->userIpKey($request, $user);

        if ($this->rateLimiter->tooManyAttempts('mfa_verify', $limiterKey)) {
            $retryAfter = max($this->rateLimiter->availableIn('mfa_verify', $limiterKey), 1);
            $this->events->record('auth.mfa.rate_limited', $user, ['reason' => 'too_many_attempts'], $request);

            return response()
                ->view('auth.mfa', $this->mfaViewData($user, $request, [
                    'rateLimitMessage' => "Terlalu banyak percobaan verifikasi OTP. Silakan coba lagi dalam {$retryAfter} detik.",
                ]), 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $this->rateLimiter->hit('mfa_verify', $limiterKey);

        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus 6 digit angka.',
        ]);

        $result = $this->challenges->verify($user, (string) $validated['code'], $request);

        if ($result['status'] === 'success') {
            $this->rateLimiter->clear('mfa_verify', $limiterKey);
            $this->rateLimiter->clear('login', Str::lower($user->email).'|'.($request->ip() ?? ''));
            $this->sessionSecurity->establishFullLogin($request, $user);

            return $this->accountHome
                ->redirectFor($user)
                ->with('status', 'Verifikasi berhasil. Anda telah masuk.');
        }

        return redirect()
            ->route('mfa')
            ->withErrors(['code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.']);
    }

    public function resend(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi OTP tidak valid. Silakan masuk kembali.');
        }

        $limiterKey = $this->userIpKey($request, $user);

        if ($this->rateLimiter->tooManyAttempts('mfa_resend', $limiterKey)) {
            $retryAfter = max($this->rateLimiter->availableIn('mfa_resend', $limiterKey), 1);
            $this->events->record('auth.mfa.rate_limited', $user, ['reason' => 'too_many_attempts'], $request);

            return response()
                ->view('auth.mfa', $this->mfaViewData($user, $request, [
                    'rateLimitMessage' => "Terlalu banyak permintaan kode OTP. Silakan coba lagi dalam {$retryAfter} detik.",
                ]), 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $this->rateLimiter->hit('mfa_resend', $limiterKey);

        $result = $this->challenges->resend($user, $request);

        if ($result['status'] === 'cooldown') {
            return redirect()
                ->route('mfa')
                ->withErrors(['code' => "Tunggu {$result['available_in']} detik sebelum meminta kode OTP baru."]);
        }

        return redirect()
            ->route('mfa')
            ->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    private function pendingUser(Request $request): ?User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $pendingKey = $this->mfaPendingKey();
        $pendingUserId = $request->session()->get($pendingKey);

        if ($pendingUserId === null || (int) $pendingUserId !== (int) $user->id) {
            return null;
        }

        if (! $user->isActive() || $user->email_verified_at === null || ! $user->isPrivileged()) {
            return null;
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function mfaView(Request $request, User $user, array $extra = []): View
    {
        return view('auth.mfa', $this->mfaViewData($user, $request, $extra));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function mfaViewData(User $user, Request $request, array $extra = []): array
    {
        $latest = $this->challenges->latestUnconsumedChallengeFor($user);
        $cooldown = max(1, (int) config('dashboard.mfa.resend_cooldown_seconds', 60));
        $resendAvailableIn = 0;

        if ($latest !== null) {
            $availableAt = $latest->last_sent_at->copy()->addSeconds($cooldown);
            $resendAvailableIn = $availableAt->isFuture()
                ? max(1, (int) ceil(now()->diffInSeconds($availableAt, true)))
                : 0;
        }

        return array_merge([
            'user' => $user,
            'resendAvailableIn' => $resendAvailableIn,
        ], $extra);
    }

    private function userIpKey(Request $request, User $user): string
    {
        return $user->id.'|'.($request->ip() ?? '');
    }

    private function mfaPendingKey(): string
    {
        return (string) config('dashboard.session.keys.mfa_pending', 'auth.mfa_pending');
    }

    private function fullLoginKey(): string
    {
        return (string) config('dashboard.session.keys.full_login_at', 'auth.full_login_at');
    }
}
