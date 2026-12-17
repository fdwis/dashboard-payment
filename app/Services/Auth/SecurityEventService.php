<?php

namespace App\Services\Auth;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Support\SensitiveDataRedactor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SecurityEventService
{
    /**
     * Only these metadata keys are ever persisted for each security event.
     *
     * @var array<string, list<string>>
     */
    private const METADATA_ALLOWLIST = [
        'auth.login.failed' => ['reason', 'account_type', 'organization_role'],
        'auth.login.succeeded' => ['account_type', 'organization_role', 'role'],
        'auth.login.mfa_required' => ['account_type', 'organization_role', 'channel'],
        'auth.login.pending_verification' => ['account_type', 'organization_role'],
        'auth.login.rate_limited' => ['reason'],
        'auth.gateway.unauthenticated' => ['reason', 'request_id'],
        'auth.portal.organization_inactive' => ['reason', 'organization_role', 'request_id'],
        'auth.logout' => ['account_type', 'organization_role'],
        'auth.mfa.sent' => ['channel'],
        'auth.mfa.failed' => ['reason', 'attempts_remaining'],
        'auth.mfa.expired' => ['channel'],
        'auth.mfa.succeeded' => ['channel'],
        'auth.mfa.resend_cooldown' => ['available_in'],
        'auth.mfa.rate_limited' => ['reason'],
        'auth.email.verified' => ['channel'],
        'auth.email.verification_resent' => ['channel'],
        'auth.email.change_requested' => ['channel'],
        'auth.email.changed' => ['channel'],
        'auth.email.change_failed' => ['reason'],
        'auth.password.reset_requested' => ['channel'],
        'auth.password.reset_completed' => ['account_type', 'organization_role'],
        'auth.password.changed' => ['account_type', 'organization_role'],
    ];

    public function __construct(private readonly SensitiveDataRedactor $redactor) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(string $event, ?User $user = null, array $metadata = [], ?Request $request = null): SecurityEvent
    {
        $request ??= request();
        $allowedKeys = self::METADATA_ALLOWLIST[$event] ?? [];
        $safeMetadata = $allowedKeys === []
            ? []
            : $this->redactor->allowOnly($metadata, $allowedKeys);

        if (array_key_exists('request_id', $safeMetadata)) {
            $requestId = $safeMetadata['request_id'];

            if (is_string($requestId)) {
                $requestId = trim((string) preg_replace('/[^A-Za-z0-9._:-]/', '', $requestId));
                $requestId = Str::limit($requestId, 100, '');

                if ($requestId !== '') {
                    $safeMetadata['request_id'] = $requestId;
                } else {
                    unset($safeMetadata['request_id']);
                }
            } else {
                unset($safeMetadata['request_id']);
            }
        }

        return SecurityEvent::create([
            'user_id' => $user?->id,
            'event' => $event,
            'ip_address' => $request?->ip(),
            'user_agent' => $this->truncate($request?->userAgent()),
            'metadata' => $safeMetadata === [] ? null : $safeMetadata,
            'created_at' => now(),
        ]);
    }

    private function truncate(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Str::limit($value, 1000, '');
    }
}
