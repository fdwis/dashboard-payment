<?php

namespace App\Services\Admin;

use App\Models\User;

class OAuthClientService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/oauth-clients', $filters)->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, array $payload): array
    {
        return $this->gateway->post($actor, '/oauth-clients', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $clientId): array
    {
        return $this->gateway->get($actor, '/oauth-clients/'.rawurlencode((string) $clientId))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, int|string $clientId, array $payload): array
    {
        return $this->gateway->patch($actor, '/oauth-clients/'.rawurlencode((string) $clientId), $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revoke(User $actor, int|string $clientId): array
    {
        return $this->gateway->delete($actor, '/oauth-clients/'.rawurlencode((string) $clientId))->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function regenerateSecret(User $actor, int|string $clientId): array
    {
        return $this->gateway->post(
            $actor,
            '/oauth-clients/'.rawurlencode((string) $clientId).'/regenerate-secret',
            null,
        )->data ?? [];
    }
}
