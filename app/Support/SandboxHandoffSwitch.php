<?php

namespace App\Support;

use App\Models\User;

class SandboxHandoffSwitch
{
    public function enabled(): bool
    {
        if (config('sandbox_environment.backchannel.enabled') !== true) {
            return false;
        }

        $appEnvironment = app()->environment();
        $configEnvironment = (string) config('app.env', '');

        if ($appEnvironment === 'sandbox'
            || $configEnvironment === 'sandbox'
            || config('sandbox_environment.environment.is_sandbox') === true) {
            return false;
        }

        return true;
    }

    public function enabledFor(?User $user): bool
    {
        return $user instanceof User
            && $user->isExternal()
            && $user->isActive()
            && $user->hasValidOrganizationContext()
            && $this->enabled();
    }
}
