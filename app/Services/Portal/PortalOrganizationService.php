<?php

namespace App\Services\Portal;

use App\Models\User;
use App\Services\Gateway\GatewayErrorMapper;
use App\Support\GatewayPayload;

class PortalOrganizationService
{
    public function __construct(
        private readonly PortalGatewayService $gateway,
        private readonly GatewayPayload $payload,
        private readonly GatewayErrorMapper $mapper,
    ) {}

    /**
     * @return array<mixed>
     */
    public function profile(User $actor): array
    {
        $payload = $this->gateway->get($actor, '/organization')->data ?? [];
        $record = $this->payload->record($payload);
        $status = strtolower((string) $this->payload->pick($record, ['status', 'organization_status'], ''));

        if (in_array($status, ['inactive', 'disabled', 'suspended', 'revoked'], true)) {
            throw $this->mapper->organizationInactiveError();
        }

        return $payload;
    }
}
