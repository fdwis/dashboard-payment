<?php

namespace App\Services\Portal;

use App\Models\User;

class PortalReferralNotifyConfigService
{
    public function __construct(private readonly PortalGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/referral-notify-configs', $filters)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function paymentTypes(User $actor): array
    {
        return $this->gateway->get($actor, '/payment-types')->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, array $payload): array
    {
        return $this->gateway->post($actor, '/referral-notify-configs', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/referral-notify-configs/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, int|string $id, array $payload): array
    {
        return $this->gateway->patch(
            $actor,
            '/referral-notify-configs/'.rawurlencode((string) $id),
            $payload,
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function archive(User $actor, int|string $id): array
    {
        return $this->gateway->delete($actor, '/referral-notify-configs/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function restore(User $actor, int|string $id): array
    {
        return $this->gateway->post(
            $actor,
            '/referral-notify-configs/'.rawurlencode((string) $id).'/restore',
            null,
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function updateNotifyUrl(User $actor, int|string $id, string $url): array
    {
        return $this->gateway->put(
            $actor,
            '/referral-notify-configs/'.rawurlencode((string) $id).'/notify-url',
            ['url_notify' => $url],
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revokeNotifyUrl(User $actor, int|string $id): array
    {
        return $this->gateway->delete(
            $actor,
            '/referral-notify-configs/'.rawurlencode((string) $id).'/notify-url',
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function updateParentNotifyUrl(User $actor, int|string $parentId, string $url): array
    {
        return $this->gateway->put(
            $actor,
            '/referral-clients/'.rawurlencode((string) $parentId).'/notify-url',
            ['url_notify' => $url],
        )->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revokeParentNotifyUrl(User $actor, int|string $parentId): array
    {
        return $this->gateway->delete(
            $actor,
            '/referral-clients/'.rawurlencode((string) $parentId).'/notify-url',
        )->data ?? [];
    }
}
