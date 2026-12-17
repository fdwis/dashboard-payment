<?php

namespace Tests\Support;

use RuntimeException;

class GatewayKeys
{
    /**
     * @var array{private: string, public: string}|null
     */
    private static ?array $cachedPair = null;

    /**
     * @return array{private: string, public: string}
     */
    public static function pair(): array
    {
        if (self::$cachedPair !== null) {
            return self::$cachedPair;
        }

        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $candidateConfig = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf';

        if (getenv('OPENSSL_CONF') && is_file((string) getenv('OPENSSL_CONF'))) {
            $options['config'] = (string) getenv('OPENSSL_CONF');
        } elseif (is_file($candidateConfig)) {
            $options['config'] = $candidateConfig;
        } elseif (is_file('C:/laragon/bin/git/mingw64/ssl/openssl.cnf')) {
            $options['config'] = 'C:/laragon/bin/git/mingw64/ssl/openssl.cnf';
        }

        $resource = openssl_pkey_new($options);

        if ($resource === false) {
            throw new RuntimeException('Unable to generate test RSA key pair.');
        }

        $private = '';
        $exported = openssl_pkey_export($resource, $private, null, $options);

        if ($exported !== true) {
            throw new RuntimeException('Unable to export test private key.');
        }

        $details = openssl_pkey_get_details($resource);

        if (! is_array($details) || ! isset($details['key'])) {
            throw new RuntimeException('Unable to read test public key.');
        }

        self::$cachedPair = [
            'private' => $private,
            'public' => $details['key'],
        ];

        return self::$cachedPair;
    }

    /**
     * @param  array<string, mixed>  $overrides  Dot-notated config overrides.
     * @return array{private: string, public: string}
     */
    public static function configure(array $overrides = []): array
    {
        $pair = self::pair();

        $defaults = [
            'gateway.base_url' => 'http://gateway.test',
            'gateway.timeout' => 5,
            'gateway.connect_timeout' => 2,
            'gateway.retry.get_attempts' => 2,
            'gateway.retry.delay_ms' => 0,
            'gateway.assertion.active_kid' => 'test-kid',
            'gateway.assertion.private_keys' => ['test-kid' => $pair['private']],
            'gateway.assertion.issuer' => 'dashboard-payment',
            'gateway.assertion.audience' => 'payment-gateway',
            'gateway.assertion.ttl_seconds' => 60,
        ];

        foreach (array_merge($defaults, $overrides) as $key => $value) {
            config([$key => $value]);
        }

        return $pair;
    }

    /**
     * @return array{header: array<string, mixed>, payload: array<string, mixed>, signature: string, signing_input: string}
     */
    public static function decode(string $assertion): array
    {
        $parts = explode('.', $assertion);

        if (count($parts) !== 3) {
            throw new RuntimeException('Assertion is not a compact JWT.');
        }

        $decode = static function (string $segment): string {
            $remainder = strlen($segment) % 4;

            if ($remainder !== 0) {
                $segment .= str_repeat('=', 4 - $remainder);
            }

            $decoded = base64_decode(strtr($segment, '-_', '+/'), true);

            if ($decoded === false) {
                throw new RuntimeException('Invalid base64url segment.');
            }

            return $decoded;
        };

        return [
            'header' => json_decode($decode($parts[0]), true, 512, JSON_THROW_ON_ERROR),
            'payload' => json_decode($decode($parts[1]), true, 512, JSON_THROW_ON_ERROR),
            'signature' => $decode($parts[2]),
            'signing_input' => $parts[0].'.'.$parts[1],
        ];
    }

    public static function verify(string $assertion, ?string $publicKey = null): bool
    {
        $publicKey ??= self::pair()['public'];
        $decoded = self::decode($assertion);

        return openssl_verify(
            $decoded['signing_input'],
            $decoded['signature'],
            $publicKey,
            OPENSSL_ALGO_SHA256,
        ) === 1;
    }
}
