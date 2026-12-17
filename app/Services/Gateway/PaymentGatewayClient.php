<?php

namespace App\Services\Gateway;

use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use Throwable;

class PaymentGatewayClient
{
    public function __construct(
        private readonly AssertionSigner $signer,
        private readonly GatewayErrorMapper $mapper,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $payload
     */
    public function json(User $user, string $method, string $path, array $query = [], ?array $payload = null): GatewayResponse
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

        return $this->request($user, strtoupper(trim($method)), $path, $rawQuery, $rawBody);
    }

    public function request(
        User $user,
        string $method,
        string $path,
        string $rawQuery = '',
        ?string $rawBody = null,
    ): GatewayResponse {
        $method = strtoupper(trim($method));

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new InvalidArgumentException('Method request Gateway tidak valid.');
        }

        if ($path === '' || ! str_starts_with($path, '/') || str_contains($path, '://') || str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException('Path request Gateway tidak valid.');
        }

        $baseUrl = rtrim((string) config('gateway.base_url', ''), '/');

        if ($baseUrl === '') {
            throw $this->mapper->configurationError();
        }

        $url = $baseUrl.$path.($rawQuery !== '' ? '?'.$rawQuery : '');
        $bodyForHash = $rawBody ?? '';
        $isGet = $method === 'GET';
        $attempts = $isGet ? max(1, (int) config('gateway.retry.get_attempts', 2)) : 1;
        $delayMs = max(0, (int) config('gateway.retry.delay_ms', 100));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $requestId = (string) Str::uuid();

            try {
                $assertion = $this->signer->sign($user, $method, $path, $rawQuery, $bodyForHash);
            } catch (GatewayConfigurationException) {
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
                        'X-Dashboard-Assertion' => $assertion,
                        'X-Request-Id' => $requestId,
                    ]);

                if ($rawBody !== null) {
                    $pending = $pending->withBody($rawBody, 'application/json');
                }

                $response = $pending->send($method, $url);
            } catch (Throwable) {
                $exception = $this->mapper->transportError($requestId);

                if ($isGet && $attempt < $attempts) {
                    $this->pause($delayMs);

                    continue;
                }

                throw $exception;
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
            $exception = $this->mapper->map($status, $payload, $resolvedRequestId, $response->headers());

            if ($isGet && $exception->isUnavailable() && $attempt < $attempts) {
                $this->pause($delayMs);

                continue;
            }

            throw $exception;
        }

        throw $this->mapper->transportError();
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

    private function pause(int $delayMs): void
    {
        if ($delayMs > 0) {
            usleep($delayMs * 1000);
        }
    }
}
