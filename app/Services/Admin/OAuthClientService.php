<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Support\GatewayPayload;

class OAuthClientService
{
    public function __construct(
        private readonly AdminGatewayService $gateway,
        private readonly GatewayPayload $payload,
    ) {}

    /**
     * @return list<array{id: string, name: string}>
     */
    public function options(User $actor): array
    {
        $options = [];

        foreach ($this->allPages($actor, '/oauth-clients', ['revoked' => false]) as $item) {
            $id = $this->payload->pick($item, ['id', 'client_id']);

            if (! is_string($id) && ! is_int($id)) {
                continue;
            }

            $id = trim((string) $id);
            $name = $this->payload->pick($item, ['name']);

            if ($id === '' || ! is_string($name) || trim($name) === '') {
                continue;
            }

            $options[$id] = ['id' => $id, 'name' => trim($name)];
        }

        return array_values($options);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return list<array<mixed>>
     */
    private function allPages(User $actor, string $path, array $query = []): array
    {
        $items = [];
        $page = 1;

        do {
            $payload = $this->gateway->get($actor, $path, array_merge($query, ['page' => $page]))->data ?? [];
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
        return $this->gateway->get($actor, '/oauth-clients', $filters)->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function create(User $actor, array $payload): array
    {
        return $this->gateway->post($actor, '/oauth-clients', $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $clientId): array
    {
        return $this->gateway->get($actor, '/oauth-clients/'.rawurlencode((string) $clientId))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function update(User $actor, int|string $clientId, array $payload): array
    {
        return $this->gateway->patch($actor, '/oauth-clients/'.rawurlencode((string) $clientId), $payload)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function revoke(User $actor, int|string $clientId): array
    {
        return $this->gateway->delete($actor, '/oauth-clients/'.rawurlencode((string) $clientId))->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function regenerateSecret(User $actor, int|string $clientId): array
    {
        return $this->gateway->post(
            $actor,
            '/oauth-clients/'.rawurlencode((string) $clientId).'/regenerate-secret',
            null,
        )->data ?? [];
    }
}
