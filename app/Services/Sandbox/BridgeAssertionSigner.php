<?php

namespace App\Services\Sandbox;

use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use OpenSSLAsymmetricKey;

class BridgeAssertionSigner
{
    public function sign(
        int|string|User $subject,
        string $method,
        string $path,
        string $rawQuery = '',
        string $rawBody = '',
    ): string {
        $method = strtoupper(trim($method));

        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            throw new InvalidArgumentException('Method assertion bridge tidak valid.');
        }

        if ($path === '' || ! str_starts_with($path, '/') || str_contains($path, '://') || str_contains($path, '?') || str_contains($path, '#')) {
            throw new InvalidArgumentException('Path assertion bridge tidak valid.');
        }

        $subject = $subject instanceof User ? (int) $subject->getKey() : $subject;

        if (is_int($subject)) {
            $subject = (string) $subject;
        }

        $subject = trim($subject);

        if (preg_match('/^[1-9][0-9]*$/D', $subject) !== 1) {
            throw new InvalidArgumentException('Subject assertion bridge tidak valid.');
        }

        [$kid, $privateKey] = $this->resolveSigningKey();

        $issuer = trim((string) config('sandbox_environment.bridge.issuer', ''));
        $audience = trim((string) config('sandbox_environment.bridge.audience', ''));

        if ($issuer === '' || $audience === '') {
            throw new BridgeAssertionException('Konfigurasi issuer/audience assertion bridge belum lengkap.');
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
            'sub' => $subject,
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
            throw new BridgeAssertionException('Gagal menyusun assertion bridge sandbox.');
        }

        $signingInput = $encodedHeader.'.'.$encodedPayload;
        $signature = '';
        $signed = @openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if ($signed !== true) {
            $this->clearOpenSslErrors();

            throw new BridgeAssertionException('Gagal menandatangani assertion bridge sandbox.');
        }

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    /**
     * @return array{0: string, 1: OpenSSLAsymmetricKey}
     */
    private function resolveSigningKey(): array
    {
        if (! function_exists('openssl_sign')) {
            throw new BridgeAssertionException('Ekstensi OpenSSL untuk assertion bridge tidak tersedia.');
        }

        $kid = config('sandbox_environment.bridge.active_kid');

        if (! is_string($kid) || trim($kid) === '') {
            throw new BridgeAssertionException('Active key id assertion bridge belum dikonfigurasi.');
        }

        $privateKeys = config('sandbox_environment.bridge.private_keys');

        if (! is_array($privateKeys) || ! isset($privateKeys[$kid]) || ! is_string($privateKeys[$kid]) || trim($privateKeys[$kid]) === '') {
            throw new BridgeAssertionException('Private key assertion bridge untuk active key id tidak tersedia.');
        }

        $privateKey = @openssl_pkey_get_private(str_replace(['\\n', '\\r'], ["\n", "\r"], $privateKeys[$kid]));

        if (! $privateKey instanceof OpenSSLAsymmetricKey) {
            $this->clearOpenSslErrors();

            throw new BridgeAssertionException('Private key assertion bridge tidak dapat dibaca.');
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
