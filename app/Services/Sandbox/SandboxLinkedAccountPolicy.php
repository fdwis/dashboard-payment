<?php

namespace App\Services\Sandbox;

use App\Models\SandboxUserLink;
use App\Models\User;

class SandboxLinkedAccountPolicy
{
    public const PASSWORD_CHANGE_MESSAGE = 'Akun ini tertaut ke Portal Production. Silakan ubah password melalui Portal Production.';

    public function isLinked(User $user): bool
    {
        return SandboxUserLink::query()
            ->where('sandbox_user_id', $user->getKey())
            ->exists();
    }

    public function ensureEmailVerified(User $user): void
    {
        if ($user->email_verified_at === null && $this->isLinked($user)) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    public function isSandboxEnvironment(): bool
    {
        return (string) config('app.env', '') === 'sandbox'
            || app()->environment('sandbox')
            || config('sandbox_environment.environment.is_sandbox') === true;
    }

    public function passwordChangeMessage(): string
    {
        return self::PASSWORD_CHANGE_MESSAGE;
    }
}
