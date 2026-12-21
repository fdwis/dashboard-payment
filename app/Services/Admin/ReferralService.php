<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Support\GatewayPayload;

class ReferralService
{
    public function __construct(
        private readonly AdminGatewayService $gateway,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @return list<array{id: int, code_referal: string, client_id: string, client_name: string}>
     */
    public function options(User $actor): array
    {
        $options = [];

        foreach ($this->allPages($actor, '/referral-clients') as $item) {
            $id = $this->payload->pick($item, ['id', 'referal_client_id']);

            if (! is_numeric($id) || (int) $id < 1) {
                continue;
            }

            $id = (int) $id;
            $options[$id] = [
                'id' => $id,
                'code_referal' => (string) ($this->payload->pick($item, ['code_referal']) ?? ''),
                'client_id' => (string) ($this->payload->pick($item, ['client_id']) ?? ''),
                'client_name' => (string) ($this->payload->pick($item, ['client_name']) ?? ''),
            ];
        }

        return array_values($options);
    }

    /**
     * @return list<array<mixed>>
     */
    private function allPages(User $actor, string $path): array
    {
        $items = [];
        $page = 1;

        do {
            $payload = $this->gateway->get($actor, $path, ['page' => $page])->data ?? [];
            $batch = $this->payload->items($payload);
            $items = array_merge($items, $batch);
            $lastPage = max(1, (int) ($this->payload->meta($payload)['last_page'] ?? 1));
            $page++;
        } while ($page <= $lastPage && $batch !== []);

        return $items;
    }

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
