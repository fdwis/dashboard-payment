<?php

namespace App\Services\Sandbox;

use App\Models\SsoAssertionReplay;
use Illuminate\Http\Request;
use OpenSSLAsymmetricKey;
use Throwable;

class BridgeAssertionVerifier
{
    private const CLOCK_SKEW_SECONDS = 5;

    private const MAX_ASSERTION_LIFETIME_SECONDS = 60;

    private const MAX_ASSERTION_LENGTH = 16_384;

    public function authenticate(Request $request): bool
    {
        return $this->verify($request);
    }

    public function verify(Request $request): bool
    {
        $assertion = $request->header('X-Sandbox-Bridge-Assertion');
        $issuer = config('sandbox_environment.bridge.issuer');
        $audience = config('sandbox_environment.bridge.audience', 'sandbox-dashboard-internal');
        $configuredKeys = config('sandbox_environment.bridge.public_keys', []);

        if (! is_string($assertion)
            || $assertion === ''
            || strlen($assertion) > self::MAX_ASSERTION_LENGTH
            || ! is_string($issuer)
            || trim($issuer) === ''
            || ! is_string($audience)
            || trim($audience) === ''
            || ! is_array($configuredKeys)
            || $configuredKeys === []) {
            return false;
        }

        $publicKeys = [];

        foreach ($configuredKeys as $keyId => $publicKey) {
            if (! is_string($keyId)
                || trim($keyId) === ''
                || ! is_string($publicKey)
                || trim($publicKey) === '') {
                $this->clearOpenSslErrors();

                return false;
            }

            $parsed = @openssl_pkey_get_public(str_replace(['\\n', '\\r'], ["\n", "\r"], $publicKey));

            if (! $parsed instanceof OpenSSLAsymmetricKey) {
                $this->clearOpenSslErrors();

                return false;
            }

            $publicKeys[$keyId] = $parsed;
        }

        if ($publicKeys === []) {
            return false;
        }

        $segments = explode('.', $assertion);

        if (count($segments) !== 3) {
            return false;
        }

        $headerJson = $this->base64UrlDecode($segments[0]);
        $payloadJson = $this->base64UrlDecode($segments[1]);
        $signature = $this->base64UrlDecode($segments[2]);

        if ($headerJson === null || $payloadJson === null || $signature === null || $signature === '') {
            return false;
        }

        try {
            $header = json_decode($headerJson, true, 512, JSON_THROW_ON_ERROR);
            $claims = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return false;
        }

        if (! is_array($header) || ! is_array($claims)) {
            return false;
        }

        if (($header['alg'] ?? null) !== 'RS256') {
            return false;
        }

        $kid = $header['kid'] ?? null;

        if (! is_string($kid) || ! array_key_exists($kid, $publicKeys)) {
            return false;
        }

        $verified = @openssl_verify(
            $segments[0].'.'.$segments[1],
            $signature,
            $publicKeys[$kid],
            OPENSSL_ALGO_SHA256,
        );

        if ($verified !== 1) {
            $this->clearOpenSslErrors();

            return false;
        }

        if (! $this->hasValidClaims($claims, trim($issuer), trim($audience), $request)) {
            return false;
        }

        return $this->recordReplay($claims, trim($issuer), trim($audience));
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function hasValidClaims(array $claims, string $issuer, string $audience, Request $request): bool
    {
        foreach ([
            'iss',
            'aud',
            'sub',
            'iat',
            'nbf',
            'exp',
            'jti',
            'htm',
            'htu',
            'body_sha256',
        ] as $requiredClaim) {
            if (! array_key_exists($requiredClaim, $claims) || $claims[$requiredClaim] === null) {
                return false;
            }
        }

        if (! is_string($claims['iss'])
            || ! hash_equals($issuer, $claims['iss'])
            || ! $this->audienceMatches($claims['aud'], $audience)
            || ! is_string($claims['sub'])
            || preg_match('/^[1-9][0-9]*$/D', $claims['sub']) !== 1
            || ! is_int($claims['iat'])
            || ! is_int($claims['nbf'])
            || ! is_int($claims['exp'])
            || ! is_string($claims['jti'])
            || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', $claims['jti']) !== 1
            || ! is_string($claims['htm'])
            || ! is_string($claims['htu'])
            || ! is_string($claims['body_sha256'])
            || preg_match('/^[a-f0-9]{64}$/D', $claims['body_sha256']) !== 1) {
            return false;
        }

        $now = now()->timestamp;

        if ($claims['iat'] > $now + self::CLOCK_SKEW_SECONDS
            || $claims['nbf'] > $now + self::CLOCK_SKEW_SECONDS
            || $claims['exp'] <= $now - self::CLOCK_SKEW_SECONDS
            || $claims['nbf'] < $claims['iat']
            || $claims['exp'] <= $claims['nbf']
            || $claims['exp'] <= $claims['iat']
            || $claims['exp'] - $claims['iat'] > self::MAX_ASSERTION_LIFETIME_SECONDS) {
            return false;
        }

        return hash_equals(strtoupper($request->getMethod()), $claims['htm'])
            && hash_equals($request->getRequestUri(), $claims['htu'])
            && hash_equals(hash('sha256', $request->getContent()), $claims['body_sha256']);
    }

    private function audienceMatches(mixed $tokenAudience, string $expectedAudience): bool
    {
        if (is_string($tokenAudience)) {
            return hash_equals($expectedAudience, $tokenAudience);
        }

        if (! is_array($tokenAudience)) {
            return false;
        }

        foreach ($tokenAudience as $audience) {
            if (is_string($audience) && hash_equals($expectedAudience, $audience)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function recordReplay(array $claims, string $issuer, string $audience): bool
    {
        try {
            SsoAssertionReplay::query()->create([
                'issuer' => $issuer,
                'jti' => $claims['jti'],
                'audience' => $audience,
                'expires_at' => now()->setTimestamp($claims['exp']),
                'created_at' => now(),
            ]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function base64UrlDecode(string $value): ?string
    {
        if ($value === '' || preg_match('/^[A-Za-z0-9_-]+$/D', $value) !== 1) {
            return null;
        }

        $remainder = strlen($value) % 4;

        if ($remainder === 1) {
            return null;
        }

        if ($remainder === 2) {
            $value .= '==';
        } elseif ($remainder === 3) {
            $value .= '=';
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    private function clearOpenSslErrors(): void
    {
        while (openssl_error_string() !== false) {
            // Drain OpenSSL error queue without exposing key details.
        }
    }
}
