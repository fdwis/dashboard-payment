<?php

namespace App\Support;

class SandboxEnvironmentGate
{
    public static function active(): bool
    {
        $appEnvironment = app()->environment();
        $configEnvironment = (string) config('app.env', '');

        if ($appEnvironment === 'production' || $configEnvironment === 'production') {
            return false;
        }

        return $appEnvironment === 'sandbox'
            || $configEnvironment === 'sandbox'
            || config('sandbox_environment.environment.is_sandbox') === true;
    }
}
