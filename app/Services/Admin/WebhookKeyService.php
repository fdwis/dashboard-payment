<?php

namespace App\Services\Admin;

use App\Models\User;

class WebhookKeyService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @return array<mixed>
     */
    public function listForParent(User $actor, int|string $parentId): array
    {
        return $this->gateway->get(
            $actor,
            '/referral-clients/'.rawurlencode((string) $parentId).'/webhook-keys',
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function issue(User $actor, int|string $parentId): array
    {
        return $this->gateway->post(
            $actor,
            '/referral-clients/'.rawurlencode((string) $parentId).'/webhook-keys',
            null,
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function activate(User $actor, int|string $keyId): array
    {
        return $this->gateway->post(
            $actor,
            '/webhook-keys/'.rawurlencode((string) $keyId).'/activate',
            null,
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revoke(User $actor, int|string $keyId): array
    {
        return $this->gateway->post(
            $actor,
            '/webhook-keys/'.rawurlencode((string) $keyId).'/revoke',
            null,
        )->data ?? [];
    }
}
