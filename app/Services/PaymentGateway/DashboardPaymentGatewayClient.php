<?php

namespace App\Services\PaymentGateway;

use App\Services\DashboardAssertion\DashboardAssertionSigner;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

class DashboardPaymentGatewayClient
{
    public function __construct(
        private DashboardAssertionSigner $signer,
        private Repository $config,
    ) {}

    public function send(
        string $method,
        string $requestTarget,
        string $body,
        int|string $userId,
        string $contentType = 'application/json',
    ): Response {
        $baseUrl = $this->baseUrl();
        $connectTimeout = $this->timeout('connect_timeout');
        $timeout = $this->timeout('timeout');
        $url = $baseUrl.$requestTarget;

        return Http::withBody($body, $contentType)
            ->connectTimeout($connectTimeout)
            ->timeout($timeout)
            ->withoutRedirecting()
            ->withRequestMiddleware(function (RequestInterface $request) use (
                $method,
                $requestTarget,
                $body,
                $userId,
            ): RequestInterface {
                $actualMethod = $request->getMethod();
                $actualTarget = $request->getRequestTarget();
                $actualBody = $this->requestBody($request);

                if (
                    $actualMethod !== $method
                    || $actualTarget !== $requestTarget
                    || $actualBody !== $body
                ) {
                    throw new RuntimeException('Payment Gateway request changed before signing.');
                }

                $assertion = $this->signer->sign(
                    $actualMethod,
                    $actualTarget,
                    $actualBody,
                    $userId,
                );

                return $request->withHeader('X-Dashboard-Assertion', $assertion);
            })
            ->send($method, $url);
    }

    private function baseUrl(): string
    {
        $baseUrl = $this->config->get('services.payment_gateway.base_url');

        if (! is_string($baseUrl) || $baseUrl === '') {
            throw new InvalidArgumentException('Payment Gateway base URL must be configured.');
        }

        $parts = parse_url($baseUrl);

        if (
            ! is_array($parts)
            || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || ! is_string($parts['host'] ?? null)
            || $parts['host'] === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || ! in_array($parts['path'] ?? '', ['', '/'], true)
        ) {
            throw new InvalidArgumentException('Payment Gateway base URL must be an HTTP origin.');
        }

        if (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535)) {
            throw new InvalidArgumentException('Payment Gateway base URL port is invalid.');
        }

        if (app()->isProduction() && $parts['scheme'] !== 'https') {
            throw new InvalidArgumentException('Payment Gateway base URL must use HTTPS in production.');
        }

        return $parts['scheme'].'://'.$parts['host']
            .(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    private function timeout(string $name): int
    {
        $timeout = $this->config->get('services.payment_gateway.'.$name);

        if (! is_int($timeout) || $timeout < 1) {
            throw new InvalidArgumentException('Payment Gateway timeout configuration is invalid.');
        }

        return $timeout;
    }

    private function requestBody(RequestInterface $request): string
    {
        $body = $request->getBody();

        if (! $body->isSeekable()) {
            throw new RuntimeException('Payment Gateway request body must be seekable.');
        }

        $body->rewind();
        $contents = $body->getContents();
        $body->rewind();

        return $contents;
    }
}
