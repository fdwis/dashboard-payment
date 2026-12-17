<?php

namespace App\Services\Admin;

use App\Models\User;

class OrganizationService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/organizations', $filters)->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, array $payload): array
    {
        return $this->gateway->post($actor, '/organizations', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/organizations/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, int|string $id, array $payload): array
    {
        return $this->gateway->patch($actor, '/organizations/'.rawurlencode((string) $id), $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revoke(User $actor, int|string $id): array
    {
        return $this->gateway->delete($actor, '/organizations/'.rawurlencode((string) $id))->data ?? [];
    }
}
