<?php

namespace App\Services\Sandbox;

use App\Models\User;
use App\Services\Gateway\GatewayErrorMapper;
use App\Services\Gateway\GatewayResponse;
use App\Services\Gateway\PaymentGatewayClient;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use Throwable;

class SandboxInternalApiClient
{
    public function __construct(
        private readonly ServiceAssertionSigner $signer,
        private readonly GatewayErrorMapper $mapper,
        private readonly PaymentGatewayClient $portalClient,
    ) {}

    public function isActive(): bool
    {
        $appEnvironment = app()->environment();
        $configEnvironment = config('app.env');

        if ($appEnvironment === 'production' || $configEnvironment === 'production') {
            return false;
        }

        return config('sandbox_environment.environment.is_sandbox') === true
            || $appEnvironment === 'sandbox'
            || $configEnvironment === 'sandbox';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function tenantsEnsure(array $payload): GatewayResponse
    {
        return $this->json('POST', '/api/internal/sso/tenants/ensure', [], $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function usersEnsure(array $payload): GatewayResponse
    {
        return $this->json('POST', '/api/internal/sso/users/ensure', [], $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function usersStatus(array $payload): GatewayResponse
    {
        return $this->json('POST', '/api/internal/sso/users/status', [], $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function usersLink(array $payload): GatewayResponse
    {
        return $this->json('POST', '/api/internal/sso/users/link', [], $payload);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $payload
     */
    public function json(string $method, string $path, array $query = [], ?array $payload = null): GatewayResponse
    {
        $rawQuery = $query === [] ? '' : http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $rawBody = null;

        if ($payload !== null) {
            try {
                $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw $this->mapper->invalidResponse();
            }
        }

        return $this->request(strtoupper(trim($method)), $path, $rawQuery, $rawBody);
    }

    public function request(
        string $method,
        string $path,
        string $rawQuery = '',
        ?string $rawBody = null,
    ): GatewayResponse {
        $requestId = (string) Str::uuid();

        if (! $this->isActive()) {
            throw $this->mapper->configurationError($requestId);
        }

        $method = strtoupper(trim($method));

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new InvalidArgumentException('Method request API Sandbox tidak valid.');
        }

        if ($path === '' || ! str_starts_with($path, '/') || str_contains($path, '://') || str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException('Path request API Sandbox tidak valid.');
        }

        $baseUrl = rtrim((string) config('gateway.base_url', ''), '/');

        if ($baseUrl === '') {
            throw $this->mapper->configurationError($requestId);
        }

        $url = $baseUrl.$path.($rawQuery !== '' ? '?'.$rawQuery : '');
        $bodyForHash = $rawBody ?? '';

        try {
            $assertion = $this->signer->sign($method, $path, $rawQuery, $bodyForHash);
        } catch (Throwable) {
            throw $this->mapper->configurationError($requestId);
        }

        try {
            $pending = Http::withOptions([
                'http_errors' => false,
                'connect_timeout' => max(1, (int) config('gateway.connect_timeout', 5)),
                'timeout' => max(1, (int) config('gateway.timeout', 15)),
            ])
                ->acceptJson()
                ->withHeaders([
                    'X-Sandbox-Service-Assertion' => $assertion,
                    'X-Request-Id' => $requestId,
                ]);

            if ($rawBody !== null) {
                $pending = $pending->withBody($rawBody, 'application/json');
            }

            $response = $pending->send($method, $url);
        } catch (Throwable) {
            throw $this->mapper->transportError($requestId);
        }

        $status = $response->status();
        $payload = $this->decodeJson($response);

        if ($status >= 200 && $status < 300) {
            $resolvedRequestId = $this->resolveRequestId($response, $payload, $requestId);

            if ($payload === null && trim($response->body()) !== '') {
                throw $this->mapper->invalidResponse($resolvedRequestId);
            }

            return new GatewayResponse(
                status: $status,
                data: $payload ?? [],
                requestId: $resolvedRequestId,
                headers: $response->headers(),
            );
        }

        $resolvedRequestId = $this->resolveRequestId($response, $payload, $requestId);

        throw $this->mapper->map($status, $payload, $resolvedRequestId, $response->headers());
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $payload
     */
    public function portalRequest(
        User $actor,
        string $method,
        string $endpoint,
        array $query = [],
        ?array $payload = null,
    ): GatewayResponse {
        if (! $this->isActive()) {
            throw $this->mapper->configurationError();
        }

        if ($endpoint === '' || ! str_starts_with($endpoint, '/') || str_contains($endpoint, '://') || str_contains($endpoint, '?') || str_contains($endpoint, '#')) {
            throw new InvalidArgumentException('Endpoint API Sandbox tidak valid.');
        }

        $path = str_starts_with($endpoint, '/api/') ? $endpoint : '/api/portal'.$endpoint;

        return $this->portalClient->json($actor, strtoupper(trim($method)), $path, $query, $payload);
    }

    public function portalSandboxStatus(User $actor): GatewayResponse
    {
        return $this->portalRequest($actor, 'GET', '/sandbox/status');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function portalSandboxWebhookPayload(User $actor, string $billCode, array $payload = []): GatewayResponse
    {
        return $this->portalRequest(
            $actor,
            'POST',
            '/sandbox/bills/'.rawurlencode($billCode).'/webhook-payload',
            [],
            $payload === [] ? null : $payload,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function portalSandboxWebhookSend(User $actor, string $billCode, array $payload = []): GatewayResponse
    {
        return $this->portalRequest(
            $actor,
            'POST',
            '/sandbox/bills/'.rawurlencode($billCode).'/webhook-send',
            [],
            $payload === [] ? null : $payload,
        );
    }

    /**
     * @return array<mixed>|null
     */
    private function decodeJson(Response $response): ?array
    {
        $body = $response->body();

        if (trim($body) === '') {
            return null;
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<mixed>|null  $payload
     */
    private function resolveRequestId(Response $response, ?array $payload, string $fallback): string
    {
        $payloadId = $payload['request_id'] ?? null;

        if (is_string($payloadId) && trim($payloadId) !== '') {
            return Str::limit(trim($payloadId), 100, '');
        }

        $headerId = $response->header('X-Request-Id');

        if (is_string($headerId) && trim($headerId) !== '') {
            return Str::limit(trim($headerId), 100, '');
        }

        return $fallback;
    }
}
