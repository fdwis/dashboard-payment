<?php

namespace App\Services\Admin;

use App\Models\User;

class InternalRoleService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginateInternal(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/users', array_merge($filters, [
            'account_type' => 'internal',
        ]))->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function updateRole(User $actor, int|string $userId, ?string $role): array
    {
        return $this->gateway->patch(
            $actor,
            '/users/'.rawurlencode((string) $userId).'/role',
            ['role' => $role],
        )->data ?? [];
    }
}
