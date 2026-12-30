<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthRateLimiter;
use App\Services\Auth\SessionSecurityService;
use App\Services\Sandbox\HandoffExchangeService;
use App\Support\AccountHome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SandboxHandoffController extends Controller
{
    private const GENERIC_ERROR = 'Kode handoff tidak valid atau sudah kedaluwarsa. Silakan masuk kembali.';

    public function __construct(
        private readonly HandoffExchangeService $handoffExchange,
        private readonly AuthRateLimiter $rateLimiter,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly AccountHome $accountHome,
    ) {}

    public function exchange(Request $request): Response|RedirectResponse
    {
        $ip = (string) $request->ip();

        if ($this->rateLimiter->tooManyAttempts('handoff', $ip)) {
            $retryAfter = max($this->rateLimiter->availableIn('handoff', $ip), 1);

            return response()
                ->view('auth.login', [
                    'rateLimitMessage' => "Terlalu banyak percobaan. Silakan coba lagi dalam {$retryAfter} detik.",
                ], 429)
                ->header('Retry-After', (string) $retryAfter);
        }

        $this->rateLimiter->hit('handoff', $ip);

        $code = $request->input('code');

        if (! is_string($code)) {
            return $this->failedRedirect();
        }

        $code = trim($code);

        if ($code === '' || strlen($code) > 512) {
            return $this->failedRedirect();
        }

        $user = $this->handoffExchange->consume($code);

        if ($user === null) {
            return $this->failedRedirect();
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $this->sessionSecurity->establishFullLogin($request, $user);

        return $this->accountHome
            ->redirectFor($user)
            ->with('status', 'Berhasil masuk ke sandbox.');
    }

    private function failedRedirect(): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->with('error', self::GENERIC_ERROR);
    }
}
