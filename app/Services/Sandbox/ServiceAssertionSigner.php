<?php

namespace App\Services\Sandbox;

use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use OpenSSLAsymmetricKey;

class ServiceAssertionSigner
{
    public function sign(
        string $method,
        string $path,
        string $rawQuery = '',
        string $rawBody = '',
    ): string {
        $method = strtoupper(trim($method));

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new InvalidArgumentException('Method assertion service tidak valid.');
        }

        if ($path === '' || ! str_starts_with($path, '/') || str_contains($path, '://') || str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException('Path assertion service tidak valid.');
        }

        [$kid, $privateKey] = $this->resolveSigningKey();

        $issuer = trim((string) config('sandbox_environment.service_assertion.issuer', ''));
        $audience = trim((string) config('sandbox_environment.service_assertion.audience', ''));

        if ($issuer === '' || $audience === '') {
            throw new ServiceAssertionException('Konfigurasi issuer/audience assertion service belum lengkap.');
        }

        $now = now()->timestamp;
        $header = [
            'alg' => 'RS256',
            'kid' => $kid,
            'typ' => 'JWT',
        ];
        $payload = [
            'iss' => $issuer,
            'aud' => $audience,
            'sub' => 'sandbox-dashboard',
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 60,
            'jti' => Str::uuid()->toString(),
            'htm' => $method,
            'htu' => $path.($rawQuery !== '' ? '?'.$rawQuery : ''),
            'body_sha256' => hash('sha256', $rawBody),
        ];

        try {
            $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        } catch (JsonException) {
            throw new ServiceAssertionException('Gagal menyusun assertion service sandbox.');
        }

        $signingInput = $encodedHeader.'.'.$encodedPayload;
        $signature = '';
        $signed = @openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if ($signed !== true) {
            $this->clearOpenSslErrors();

            throw new ServiceAssertionException('Gagal menandatangani assertion service sandbox.');
        }

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    /**
     * @return array{0: string, 1: OpenSSLAsymmetricKey}
     */
    private function resolveSigningKey(): array
    {
        if (! function_exists('openssl_sign')) {
            throw new ServiceAssertionException('Ekstensi OpenSSL untuk assertion service tidak tersedia.');
        }

        $kid = config('sandbox_environment.service_assertion.active_kid');

        if (! is_string($kid) || trim($kid) === '') {
            throw new ServiceAssertionException('Active key id assertion service belum dikonfigurasi.');
        }

        $privateKeys = config('sandbox_environment.service_assertion.private_keys');

        if (! is_array($privateKeys) || ! isset($privateKeys[$kid]) || ! is_string($privateKeys[$kid]) || trim($privateKeys[$kid]) === '') {
            throw new ServiceAssertionException('Private key assertion service untuk active key id tidak tersedia.');
        }

        $privateKey = @openssl_pkey_get_private(str_replace(['\\n', '\\r'], ["\n", "\r"], $privateKeys[$kid]));

        if (! $privateKey instanceof OpenSSLAsymmetricKey) {
            $this->clearOpenSslErrors();

            throw new ServiceAssertionException('Private key assertion service tidak dapat dibaca.');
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
