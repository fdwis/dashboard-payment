<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Sandbox\SandboxLinkedAccountPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class LoginService
{
    public const OUTCOME_FAILED = 'failed';

    public const OUTCOME_UNVERIFIED = 'unverified';

    public const OUTCOME_MFA = 'mfa';

    public const OUTCOME_SUCCESS = 'success';

    public function __construct(
        private readonly SecurityEventService $events,
        private readonly LoginAttemptService $attempts,
        private readonly SessionSecurityService $sessionSecurity,
        private readonly MfaChallengeService $mfaChallenges,
        private readonly AuthRateLimiter $rateLimiter,
        private readonly SandboxLinkedAccountPolicy $sandboxLinks,
    ) {}

    public function attempt(Request $request, string $email, string $password): string
    {
        $provider = Auth::guard('web')->getProvider();
        $user = $provider->retrieveByCredentials(['email' => $email]);

        if (! $user instanceof User || ! $provider->validateCredentials($user, ['password' => $password])) {
            $this->recordFailure($request, $email, $user instanceof User ? $user : null, 'invalid_credentials');

            return self::OUTCOME_FAILED;
        }

        if (! $user->isActive()) {
            $this->recordFailure($request, $email, $user, 'account_inactive');

            return self::OUTCOME_FAILED;
        }

        if (! $user->hasValidRoleConfiguration()) {
            $this->recordFailure($request, $email, $user, 'invalid_account_configuration');

            return self::OUTCOME_FAILED;
        }

        $this->sandboxLinks->ensureEmailVerified($user);

        if ($user->email_verified_at === null) {
            $this->attempts->record($email, $user, false, 'email_unverified', $request);
            $this->events->record('auth.login.pending_verification', $user, [
                'account_type' => $user->account_type,
                'organization_role' => $user->organization_role,
            ], $request);
            $this->sessionSecurity->markPendingVerification($request, $user);

            return self::OUTCOME_UNVERIFIED;
        }

        $this->attempts->record($email, $user, true, null, $request);

        if ($user->isPrivileged()) {
            $this->sessionSecurity->markMfaPending($request, $user);
            $this->mfaChallenges->issue($user, $request);
            $this->events->record('auth.login.mfa_required', $user, [
                'account_type' => $user->account_type,
                'organization_role' => $user->organization_role,
                'channel' => 'email',
            ], $request);

            return self::OUTCOME_MFA;
        }

        $this->sessionSecurity->establishFullLogin($request, $user);
        $this->events->record('auth.login.succeeded', $user, [
            'account_type' => $user->account_type,
            'organization_role' => $user->organization_role,
            'role' => $user->role,
        ], $request);
        $this->rateLimiter->clear('login', Str::lower($email).'|'.($request->ip() ?? ''));

        return self::OUTCOME_SUCCESS;
    }

    private function recordFailure(Request $request, string $email, ?User $user, string $reason): void
    {
        $this->attempts->record($email, $user, false, $reason, $request);
        $this->events->record('auth.login.failed', $user, [
            'reason' => $reason,
            'account_type' => $user?->account_type,
            'organization_role' => $user?->organization_role,
        ], $request);
    }
}
