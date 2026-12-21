<?php

namespace App\Services\Admin;

use App\Models\User;

class ReferralService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/referral-clients', $filters)->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, array $payload): array
    {
        return $this->gateway->post($actor, '/referral-clients', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/referral-clients/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, int|string $id, array $payload): array
    {
        return $this->gateway->patch($actor, '/referral-clients/'.rawurlencode((string) $id), $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function updateNotifyUrl(User $actor, int|string $id, string $url): array
    {
        return $this->gateway->put(
            $actor,
            '/referral-clients/'.rawurlencode((string) $id).'/notify-url',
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
            '/referral-clients/'.rawurlencode((string) $id).'/notify-url',
        )->data ?? [];
    }
}
