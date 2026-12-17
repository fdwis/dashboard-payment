<?php

namespace App\Services\Admin;

use App\Models\User;

class NotifyLogService
{
    public function __construct(private readonly AdminGatewayService $gateway) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<mixed>
     */
    public function paginate(User $actor, array $filters = []): array
    {
        return $this->gateway->get($actor, '/notify-logs', $filters)->data ?? [];
    }

    /**
     * @return array<mixed>
     */
    public function find(User $actor, int|string $id): array
    {
        return $this->gateway->get($actor, '/notify-logs/'.rawurlencode((string) $id))->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function retry(User $actor, int|string $id, array $payload = []): array
    {
        return $this->gateway->post(
            $actor,
            '/notify-logs/'.rawurlencode((string) $id).'/retry',
            $payload === [] ? null : $payload,
        )->data ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<mixed>
     */
    public function retryFailed(User $actor, array $payload = []): array
    {
        return $this->gateway->post(
            $actor,
            '/notify-logs/retry-failed',
            $payload === [] ? null : $payload,
        )->data ?? [];
    }
}
