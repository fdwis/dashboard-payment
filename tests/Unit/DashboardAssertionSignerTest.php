<?php

use App\Services\DashboardAssertion\DashboardAssertionSigner;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    $key = openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);

    expect($key)->not->toBeFalse();

    $details = openssl_pkey_get_details($key);
    $privateKey = '';

    expect(openssl_pkey_export($key, $privateKey))->toBeTrue();

    $this->privateKey = $privateKey;
    $this->publicKey = $details['key'];
    $this->activeKid = 'dashboard-test-key';

    config([
        'services.payment_gateway.assertion.issuer' => 'https://dashboard.test',
        'services.payment_gateway.assertion.audience' => 'payment-gateway-api',
        'services.payment_gateway.assertion.active_kid' => $this->activeKid,
        'services.payment_gateway.assertion.private_keys' => [
            $this->activeKid => $this->privateKey,
        ],
    ]);

    Carbon::setTestNow('2026-12-10 12:00:00 UTC');
});

afterEach(function (): void {
    Carbon::setTestNow();
    JWT::$timestamp = null;
});

it('creates a signed assertion with the gateway contract and preserves the raw request target', function (): void {
    $body = '{"amount":100,"currency":"USD"}';
    $requestTarget = '/api/transfers?b=2&a=%2f';
    $assertion = app(DashboardAssertionSigner::class)->sign('POST', $requestTarget, $body, 42);
    $headers = new stdClass;
    JWT::$timestamp = Carbon::now()->timestamp;
    $claims = JWT::decode($assertion, new Key($this->publicKey, 'RS256'), $headers);

    expect($headers->alg)->toBe('RS256')
        ->and($headers->kid)->toBe($this->activeKid)
        ->and($claims->iss)->toBe('https://dashboard.test')
        ->and($claims->aud)->toBe('payment-gateway-api')
        ->and($claims->sub)->toBe('42')
        ->and($claims->iat)->toBe(Carbon::now()->timestamp)
        ->and($claims->nbf)->toBe($claims->iat)
        ->and($claims->exp - $claims->iat)->toBe(60)
        ->and($claims->jti)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i')
        ->and($claims->htm)->toBe('POST')
        ->and($claims->htu)->toBe($requestTarget)
        ->and($claims->body_sha256)->toBe(hash('sha256', $body));
});

it('uses the standard sha256 hash for an empty body', function (): void {
    $assertion = app(DashboardAssertionSigner::class)->sign('GET', '/api/profile', '', '7');
    JWT::$timestamp = Carbon::now()->timestamp;
    $claims = JWT::decode($assertion, new Key($this->publicKey, 'RS256'));

    expect($claims->body_sha256)->toBe('e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855')
        ->and($claims->sub)->toBe('7');
});

it('creates a new uuid v4 jti for each assertion', function (): void {
    $signer = app(DashboardAssertionSigner::class);
    $key = new Key($this->publicKey, 'RS256');

    JWT::$timestamp = Carbon::now()->timestamp;
    $firstClaims = JWT::decode($signer->sign('GET', '/api/profile', '', 7), $key);
    $secondClaims = JWT::decode($signer->sign('GET', '/api/profile', '', 7), $key);

    expect($firstClaims->jti)->not->toBe($secondClaims->jti);
});

it('restores escaped newlines in the configured private key', function (): void {
    config([
        'services.payment_gateway.assertion.private_keys' => [
            $this->activeKid => str_replace("\n", '\\n', $this->privateKey),
        ],
    ]);

    $assertion = app(DashboardAssertionSigner::class)->sign('GET', '/api/profile', '', 7);
    JWT::$timestamp = Carbon::now()->timestamp;
    $claims = JWT::decode($assertion, new Key($this->publicKey, 'RS256'));

    expect($claims->sub)->toBe('7');
});

it('rejects invalid method request target and subject values', function (): void {
    $signer = app(DashboardAssertionSigner::class);

    foreach ([
        ['get', '/api/profile', '', 7],
        ['GET /', '/api/profile', '', 7],
        ['GET', 'https://gateway.test/api/profile', '', 7],
        ['GET', '//gateway.test/api/profile', '', 7],
        ['GET', '/api/profile#fragment', '', 7],
        ['GET', "/api/profile\n", '', 7],
        ['GET', '/api/profile', '', 0],
        ['GET', '/api/profile', '', '007'],
        ['GET', '/api/profile', '', '+7'],
    ] as [$method, $requestTarget, $body, $userId]) {
        expect(fn () => $signer->sign($method, $requestTarget, $body, $userId))
            ->toThrow(InvalidArgumentException::class);
    }
});

it('fails closed when issuer audience active key or signing key is invalid', function (): void {
    $signer = app(DashboardAssertionSigner::class);

    config(['services.payment_gateway.assertion.issuer' => '']);
    expect(fn () => $signer->sign('GET', '/api/profile', '', 7))
        ->toThrow(InvalidArgumentException::class);

    config([
        'services.payment_gateway.assertion.issuer' => 'https://dashboard.test',
        'services.payment_gateway.assertion.audience' => null,
    ]);
    expect(fn () => $signer->sign('GET', '/api/profile', '', 7))
        ->toThrow(InvalidArgumentException::class);

    config([
        'services.payment_gateway.assertion.audience' => 'payment-gateway-api',
        'services.payment_gateway.assertion.active_kid' => 'missing-key',
    ]);
    expect(fn () => $signer->sign('GET', '/api/profile', '', 7))
        ->toThrow(InvalidArgumentException::class);

    config([
        'services.payment_gateway.assertion.active_kid' => $this->activeKid,
        'services.payment_gateway.assertion.private_keys' => [
            $this->activeKid => 'not a private key',
        ],
    ]);
    expect(fn () => $signer->sign('GET', '/api/profile', '', 7))
        ->toThrow(InvalidArgumentException::class, 'Dashboard assertion signing key is invalid.');
});

it('rejects RSA signing keys shorter than 2048 bits', function (): void {
    $shortKey = openssl_pkey_new([
        'private_key_bits' => 1024,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    $privateKey = '';

    expect($shortKey)->not->toBeFalse()
        ->and(openssl_pkey_export($shortKey, $privateKey))->toBeTrue();

    config([
        'services.payment_gateway.assertion.private_keys' => [
            $this->activeKid => $privateKey,
        ],
    ]);

    expect(fn () => app(DashboardAssertionSigner::class)->sign('GET', '/api/profile', '', 7))
        ->toThrow(InvalidArgumentException::class, 'Dashboard assertion signing key is invalid.');
});
