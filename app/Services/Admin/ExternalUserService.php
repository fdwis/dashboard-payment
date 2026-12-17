<?php

namespace App\Services\Admin;

use App\Models\User;

class ExternalUserService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, int|string $organizationId, array $filters = []): array
    {
        return $this->gateway->get(
            $actor,
            '/organizations/'.rawurlencode((string) $organizationId).'/users',
            $filters,
        )->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, int|string $organizationId, array $payload): array
    {
        return $this->gateway->post(
            $actor,
            '/organizations/'.rawurlencode((string) $organizationId).'/users',
            $payload,
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $organizationId, int|string $userId): array
    {
        return $this->gateway->get(
            $actor,
            '/organizations/'.rawurlencode((string) $organizationId).'/users/'.rawurlencode((string) $userId),
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function updateStatus(User $actor, int|string $userId, string $status): array
    {
        return $this->gateway->patch(
            $actor,
            '/users/'.rawurlencode((string) $userId).'/status',
            ['status' => $status],
        )->data ?? [];
    }
}
