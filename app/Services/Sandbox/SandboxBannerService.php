<?php

namespace App\Services\Sandbox;

use App\Models\User;
use App\Support\GatewayPayload;
use App\Support\SandboxEnvironmentGate;
use Throwable;

class SandboxBannerService
{
    public function __construct(
        private readonly SandboxInternalApiClient $client,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @return array{
     *     last_reset_at: ?string,
     *     last_reset_reason: ?string,
     *     unavailable: bool
     * }|null
     */
    public function forCurrentUser(): ?array
    {
        if (! SandboxEnvironmentGate::active()) {
            return null;
        }

        $user = auth()->user();

        if (! $user instanceof User || ! $user->isExternal()) {
            return [
                'last_reset_at' => null,
                'last_reset_reason' => null,
                'unavailable' => false,
            ];
        }

        try {
            $response = $this->client->portalSandboxStatus($user);
        } catch (Throwable) {
            return [
                'last_reset_at' => null,
                'last_reset_reason' => null,
                'unavailable' => true,
            ];
        }

        $rawPayload = is_array($response->data ?? null) ? $response->data : [];
        $record = $this->payload->record($rawPayload);
        $lastResetAt = $record['last_reset_at'] ?? $rawPayload['last_reset_at'] ?? null;
        $lastResetReason = $record['last_reset_reason'] ?? $rawPayload['last_reset_reason'] ?? null;

        return [
            'last_reset_at' => is_string($lastResetAt) && trim($lastResetAt) !== ''
                ? trim($lastResetAt)
                : null,
            'last_reset_reason' => is_string($lastResetReason) && trim($lastResetReason) !== ''
                ? trim($lastResetReason)
                : null,
            'unavailable' => false,
        ];
    }
}
