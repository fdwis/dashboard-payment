<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Support\GatewayPayload;

class ReferralNotifyConfigService
{
    public function __construct(
        private readonly AdminGatewayService $gateway,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @return list<array{id: int, name: string}>
     */
    public function paymentTypes(User $actor): array
    {
        $options = [];

        foreach ($this->payload->items($this->gateway->get($actor, '/payment-types')->data ?? []) as $item) {
            $id = $this->payload->pick($item, ['id']);
            $name = $this->payload->pick($item, ['name', 'nama']);

            if (is_numeric($id) && (int) $id > 0 && is_string($name) && trim($name) !== '') {
                $options[(int) $id] = ['id' => (int) $id, 'name' => trim($name)];
            }
        }

        return array_values($options);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/referral-notify-configs', $filters)->data ?? [];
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
}
