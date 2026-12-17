<?php

namespace App\Services\Portal;

use App\Models\User;

class PortalOAuthClientService
{
    public function __construct(private readonly PortalGatewayService $gateway) {}

    /**
     * @return array<mixed>
     */
    public function show(User $actor): array
    {
        return $this->gateway->get($actor, '/oauth-client')->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, array $payload): array
    {
        return $this->gateway->patch($actor, '/oauth-client', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function regenerateSecret(User $actor): array
    {
        return $this->gateway->post($actor, '/oauth-client/regenerate-secret', null)->data ?? [];
    }
}
