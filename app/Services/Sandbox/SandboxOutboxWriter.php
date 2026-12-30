<?php

namespace App\Services\Sandbox;

use App\Models\SsoOutboxEvent;
use App\Models\User;
use Illuminate\Support\Str;

class SandboxOutboxWriter
{
    public const SOURCE_DASHBOARD = 'dashboard';

    public const TYPE_USER_LOGOUT = 'user.logout';

    public const TYPE_USER_PASSWORD_CHANGED = 'user.password_changed';

    public const TYPE_USER_PASSWORD_RESET = 'user.password_reset';

    public function isConfigured(): bool
    {
        if (config('sandbox_environment.backchannel.enabled') !== true) {
            return false;
        }

        $portalUrl = config('sandbox_environment.portal_url');

        return is_string($portalUrl) && trim($portalUrl) !== '';
    }

    public function recordLogout(User $user): ?SsoOutboxEvent
    {
        return $this->record($user, self::TYPE_USER_LOGOUT, []);
    }

    public function recordPasswordChanged(User $user, string $passwordHash): ?SsoOutboxEvent
    {
        return $this->record($user, self::TYPE_USER_PASSWORD_CHANGED, [
            'password_hash' => $passwordHash,
        ]);
    }

    public function recordPasswordReset(User $user, string $passwordHash): ?SsoOutboxEvent
    {
        return $this->record($user, self::TYPE_USER_PASSWORD_RESET, [
            'password_hash' => $passwordHash,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(User $user, string $type, array $payload): ?SsoOutboxEvent
    {
        if (! $this->isConfigured()) {
            return null;
        }

        return SsoOutboxEvent::query()->create([
            'event_id' => (string) Str::uuid(),
            'type' => $type,
            'production_user_id' => (int) $user->getKey(),
            'source' => self::SOURCE_DASHBOARD,
            'payload' => $payload,
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
        ]);
    }
}
