<?php

namespace App\Services\Gateway;

use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use OpenSSLAsymmetricKey;

class AssertionSigner
{
    /**
     * @throws GatewayConfigurationException
     */
    public function sign(User $user, string $method, string $path, string $rawQuery = '', string $rawBody = ''): string
    {
        $method = strtoupper(trim($method));

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new InvalidArgumentException('Method request Gateway tidak valid.');
        }

        if ($path === '' || ! str_starts_with($path, '/') || str_contains($path, '://') || str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException('Path request Gateway tidak valid.');
        }

        $subject = (int) $user->getKey();

        if ($subject <= 0) {
            throw new InvalidArgumentException('Subject assertion tidak valid.');
        }

        [$kid, $privateKey] = $this->resolveSigningKey();

        $issuer = (string) config('gateway.assertion.issuer', '');
        $audience = (string) config('gateway.assertion.audience', '');

        if ($issuer === '' || $audience === '') {
            throw new GatewayConfigurationException('Konfigurasi issuer/audience assertion belum lengkap.');
        }

        $ttl = min(60, max(1, (int) config('gateway.assertion.ttl_seconds', 60)));
        $now = now()->timestamp;
        $htu = $path.($rawQuery !== '' ? '?'.$rawQuery : '');

        $header = [
            'alg' => 'RS256',
            'kid' => $kid,
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $issuer,
            'aud' => $audience,
            'sub' => (string) $subject,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => Str::uuid()->toString(),
            'htm' => $method,
            'htu' => $htu,
            'body_sha256' => hash('sha256', $rawBody),
        ];

        try {
            $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        } catch (JsonException) {
            throw new GatewayConfigurationException('Gagal menyusun assertion Payment Gateway.');
        }

        $signingInput = $encodedHeader.'.'.$encodedPayload;
        $signature = '';
        $signed = @openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if ($signed !== true) {
            $this->clearOpenSslErrors();

            throw new GatewayConfigurationException('Gagal menandatangani assertion Payment Gateway.');
        }

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    /**
     * @return array{0: string, 1: OpenSSLAsymmetricKey}
     *
     * @throws GatewayConfigurationException
     */
    private function resolveSigningKey(): array
    {
        if (! function_exists('openssl_sign')) {
            throw new GatewayConfigurationException('Ekstensi OpenSSL untuk assertion tidak tersedia.');
        }

        $kid = config('gateway.assertion.active_kid');

        if (! is_string($kid) || trim($kid) === '') {
            throw new GatewayConfigurationException('Active key id assertion belum dikonfigurasi.');
        }

        $privateKeys = config('gateway.assertion.private_keys');

        if (! is_array($privateKeys) || ! isset($privateKeys[$kid]) || ! is_string($privateKeys[$kid]) || trim($privateKeys[$kid]) === '') {
            throw new GatewayConfigurationException('Private key assertion untuk active key id tidak tersedia.');
        }

        $privateKey = @openssl_pkey_get_private($privateKeys[$kid]);

        if (! $privateKey instanceof OpenSSLAsymmetricKey) {
            $this->clearOpenSslErrors();

            throw new GatewayConfigurationException('Private key assertion tidak dapat dibaca.');
        }

        return [$kid, $privateKey];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function clearOpenSslErrors(): void
    {
        while (openssl_error_string() !== false) {
            // Drain OpenSSL error queue without exposing key details.
        }
    }
}
