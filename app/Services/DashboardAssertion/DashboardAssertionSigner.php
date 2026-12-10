<?php

namespace App\Services\DashboardAssertion;

use Firebase\JWT\JWT;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class DashboardAssertionSigner
{
    public function __construct(private Repository $config) {}

    public function sign(string $method, string $requestTarget, string $body, int|string $userId): string
    {
        $this->validateMethod($method);
        $this->validateRequestTarget($requestTarget);
        $subject = $this->validateSubject($userId);

        $issuer = $this->config->get('services.payment_gateway.assertion.issuer');
        $audience = $this->config->get('services.payment_gateway.assertion.audience');
        $activeKid = $this->config->get('services.payment_gateway.assertion.active_kid');
        $privateKeys = $this->config->get('services.payment_gateway.assertion.private_keys');

        if (! is_string($issuer) || $issuer === '' || ! is_string($audience) || $audience === '') {
            throw new InvalidArgumentException('Dashboard assertion issuer and audience must be configured.');
        }

        if (! is_string($activeKid) || $activeKid === '' || ! is_array($privateKeys) || ! array_key_exists($activeKid, $privateKeys)) {
            throw new InvalidArgumentException('Dashboard assertion active signing key is not configured.');
        }

        $privateKey = $this->validatePrivateKey($privateKeys[$activeKid]);
        $issuedAt = now()->timestamp;

        $payload = [
            'iss' => $issuer,
            'aud' => $audience,
            'sub' => $subject,
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $issuedAt + 60,
            'jti' => (string) Str::uuid(),
            'htm' => $method,
            'htu' => $requestTarget,
            'body_sha256' => hash('sha256', $body),
        ];

        try {
            return JWT::encode($payload, $privateKey, 'RS256', $activeKid);
        } catch (Throwable) {
            throw new RuntimeException('Unable to create dashboard assertion.');
        }
    }

    private function validateMethod(string $method): void
    {
        if (preg_match('/^[A-Z][A-Z0-9!#$%&\'*+.^_`|~-]*$/D', $method) !== 1) {
            throw new InvalidArgumentException('Dashboard assertion HTTP method is invalid.');
        }
    }

    private function validateRequestTarget(string $requestTarget): void
    {
        if (
            ! str_starts_with($requestTarget, '/')
            || str_starts_with($requestTarget, '//')
            || str_contains($requestTarget, '#')
            || preg_match('/[\x00-\x20\x7F]/', $requestTarget) === 1
        ) {
            throw new InvalidArgumentException('Dashboard assertion request-target is invalid.');
        }
    }

    private function validateSubject(int|string $userId): string
    {
        $subject = (string) $userId;

        if (preg_match('/^[1-9][0-9]*$/D', $subject) !== 1) {
            throw new InvalidArgumentException('Dashboard assertion subject must be a canonical positive user ID.');
        }

        return $subject;
    }

    private function validatePrivateKey(mixed $privateKey): string
    {
        if (! is_string($privateKey) || $privateKey === '') {
            throw new InvalidArgumentException('Dashboard assertion signing key is invalid.');
        }

        $privateKey = str_replace(['\\r\\n', '\\n', '\\r'], ["\r\n", "\n", "\r"], $privateKey);
        $key = @openssl_pkey_get_private($privateKey);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if (
            ! is_array($details)
            || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($details['bits'] ?? 0) < 2048
        ) {
            throw new InvalidArgumentException('Dashboard assertion signing key is invalid.');
        }

        return $privateKey;
    }
}
