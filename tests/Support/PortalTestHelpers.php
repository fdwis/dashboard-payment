<?php

namespace Tests\Support;

use App\Models\User;

trait PortalTestHelpers
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function actingAsPortalUser(
        string $organizationRole = 'owner',
        int $organizationId = 10,
        array $overrides = [],
    ): User {
        GatewayKeys::configure();

        $factory = match ($organizationRole) {
            'admin' => User::factory()->externalAdmin($organizationId),
            'member' => User::factory()->externalMember($organizationId),
            default => User::factory()->externalOwner($organizationId),
        };

        $user = $factory->create($overrides);

        $this->actingAs($user)->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ]);

        return $user;
    }
}
