<?php

namespace App\Services\Portal;

use App\Models\User;

class PortalAuditLogService
{
    public function __construct(private readonly PortalGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/audit-logs', $filters)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/audit-logs/'.rawurlencode((string) $id))->data ?? [];
    }
}
