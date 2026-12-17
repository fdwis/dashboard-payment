<?php

namespace App\Services\Portal;

use App\Models\User;

class PortalIpWhitelistService
{
    public function __construct(private readonly PortalGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/ip-whitelists', $filters)->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, array $payload): array
    {
        return $this->gateway->post($actor, '/ip-whitelists', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/ip-whitelists/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, int|string $id, array $payload): array
    {
        return $this->gateway->patch($actor, '/ip-whitelists/'.rawurlencode((string) $id), $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revoke(User $actor, int|string $id): array
    {
        return $this->gateway->delete($actor, '/ip-whitelists/'.rawurlencode((string) $id))->data ?? [];
    }
}
