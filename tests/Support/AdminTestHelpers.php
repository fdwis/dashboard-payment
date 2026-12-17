<?php

namespace Tests\Support;

use App\Models\User;

trait AdminTestHelpers
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function actingAsFullAdmin(string $state = 'super-admin', array $overrides = []): User
    {
        GatewayKeys::configure();

        $user = match ($state) {
            'staff' => User::factory()->internalAdmin()->create($overrides),
            'root' => User::factory()->internalSuperAdmin()->create($overrides),
            default => User::factory()->internalSuperAdmin()->create($overrides),
        };

        $this->actingAs($user)->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ]);

        return $user;
    }
}
