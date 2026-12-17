<?php

namespace App\Services\Portal;

use App\Models\User;
use App\Services\Gateway\GatewayResponse;
use App\Services\Gateway\PaymentGatewayClient;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

class PortalGatewayService
{
    public function __construct(private readonly PaymentGatewayClient $client) {}

    /**
     * @param  array<string, mixed>  $query
     */
    public function get(User $actor, string $endpoint, array $query = []): GatewayResponse
    {
        return $this->request($actor, 'GET', $endpoint, $query);
    }

    /**
     * @param  array<mixed>|null  $payload
     */
    public function post(User $actor, string $endpoint, ?array $payload = null): GatewayResponse
    {
        return $this->request($actor, 'POST', $endpoint, [], $payload);
    }

    /**
     * @param  array<mixed>|null  $payload
     */
    public function put(User $actor, string $endpoint, ?array $payload = null): GatewayResponse
    {
        return $this->request($actor, 'PUT', $endpoint, [], $payload);
    }

    /**
     * @param  array<mixed>|null  $payload
     */
    public function patch(User $actor, string $endpoint, ?array $payload = null): GatewayResponse
    {
        return $this->request($actor, 'PATCH', $endpoint, [], $payload);
    }

    public function delete(User $actor, string $endpoint): GatewayResponse
    {
        return $this->request($actor, 'DELETE', $endpoint);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $payload
     */
    public function request(
        User $actor,
        string $method,
        string $endpoint,
        array $query = [],
        ?array $payload = null,
    ): GatewayResponse {
        $this->ensureAuthorized($actor);
        $this->ensureValidEndpoint($endpoint);

        return $this->client->json(
            $actor,
            strtoupper($method),
            '/api/portal'.$endpoint,
            $query,
            $payload,
        );
    }

    /**
     * @throws AuthorizationException
     */
    private function ensureAuthorized(User $actor): void
    {
        if (! $actor->isActive() || ! $actor->isExternal() || ! $actor->hasValidOrganizationContext()) {
            throw new AuthorizationException('Akses portal tenant diperlukan.');
        }
    }

    private function ensureValidEndpoint(string $endpoint): void
    {
        if ($endpoint === '' || ! str_starts_with($endpoint, '/') || str_contains($endpoint, '://') || str_contains($endpoint, '?') || str_contains($endpoint, '#')) {
            throw new InvalidArgumentException('Endpoint Gateway tidak valid.');
        }
    }
}
