<?php

use App\Models\User;
use App\Services\Sandbox\BridgeAssertionException;
use App\Services\Sandbox\BridgeAssertionSigner;
use Tests\Support\GatewayKeys;

beforeEach(function () {
    $pair = GatewayKeys::pair();

    config([
        'sandbox_environment.bridge.issuer' => 'https://pay.example',
        'sandbox_environment.bridge.audience' => 'sandbox-dashboard-internal',
        'sandbox_environment.bridge.active_kid' => 'bridge-kid-1',
        'sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $pair['private']],
        'sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => $pair['public']],
    ]);
});

test('sandbox bridge signer creates a valid rs256 jwt with required claims and kid', function () {
    $pair = GatewayKeys::pair();
    $rawBody = "{\n  \"name\": \"Budi\",\n  \"amount\": 1000\n}";
    $assertion = app(BridgeAssertionSigner::class)->sign(
        '42',
        'post',
        '/internal/sso/handoff/prepare',
        'b=2&a=1',
        $rawBody,
    );

    $decoded = GatewayKeys::decode($assertion);
    $now = now()->timestamp;

    expect($decoded['header']['alg'])->toBe('RS256')
        ->and($decoded['header']['kid'])->toBe('bridge-kid-1')
        ->and($decoded['header']['typ'])->toBe('JWT')
        ->and($decoded['payload']['iss'])->toBe('https://pay.example')
        ->and($decoded['payload']['aud'])->toBe('sandbox-dashboard-internal')
        ->and($decoded['payload']['sub'])->toBe('42')
        ->and($decoded['payload']['htm'])->toBe('POST')
        ->and($decoded['payload']['htu'])->toBe('/internal/sso/handoff/prepare?b=2&a=1')
        ->and($decoded['payload']['body_sha256'])->toBe(hash('sha256', $rawBody))
        ->and($decoded['payload']['iat'])->toBeInt()->toBeGreaterThanOrEqual($now - 1)
        ->and($decoded['payload']['nbf'])->toBe($decoded['payload']['iat'])
        ->and($decoded['payload']['exp'] - $decoded['payload']['iat'])->toBe(60)
        ->and($decoded['payload']['exp'])->toBeLessThanOrEqual($now + 61)
        ->and($decoded['payload']['jti'])->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/')
        ->and(GatewayKeys::verify($assertion, $pair['public']))->toBeTrue();
});

test('sandbox bridge signer accepts user subjects and escaped newline private keys', function () {
    $user = new User;
    $user->id = 7;

    $assertion = app(BridgeAssertionSigner::class)->sign($user, 'post', '/internal/sso/events');
    $decoded = GatewayKeys::decode($assertion);

    expect($decoded['payload']['sub'])->toBe('7')
        ->and($decoded['payload']['htu'])->toBe('/internal/sso/events')
        ->and($decoded['payload']['body_sha256'])->toBe(hash('sha256', ''));

    $escaped = str_replace(["\r", "\n"], ['\\r', '\\n'], config('sandbox_environment.bridge.private_keys.bridge-kid-1'));
    config(['sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $escaped]]);

    $escapedAssertion = app(BridgeAssertionSigner::class)->sign(8, 'post', '/internal/sso/events');

    expect(GatewayKeys::verify($escapedAssertion, GatewayKeys::pair()['public']))->toBeTrue();
});

test('sandbox bridge signer generates unique jti values and validates method path and subject', function () {
    $signer = app(BridgeAssertionSigner::class);

    $first = GatewayKeys::decode($signer->sign(1, 'POST', '/internal/sso/events'));
    $second = GatewayKeys::decode($signer->sign(1, 'POST', '/internal/sso/events'));

    expect($first['payload']['jti'])->not->toBe($second['payload']['jti']);

    expect(fn () => $signer->sign(1, 'TRACE', '/internal/sso/events'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign(1, 'POST', 'internal/sso/events'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign(1, 'POST', '/internal/sso/events?x=1'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign(1, 'POST', 'https://evil.test/events'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign(0, 'POST', '/internal/sso/events'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign('abc', 'POST', '/internal/sso/events'))->toThrow(InvalidArgumentException::class);
});

test('sandbox bridge signer fails closed on invalid configuration without leaking key material', function () {
    $signer = app(BridgeAssertionSigner::class);

    config(['sandbox_environment.bridge.active_kid' => null]);
    expect(fn () => $signer->sign(1, 'POST', '/internal/sso/events'))
        ->toThrow(BridgeAssertionException::class);

    config(['sandbox_environment.bridge.active_kid' => 'unknown-kid']);
    expect(fn () => $signer->sign(1, 'POST', '/internal/sso/events'))
        ->toThrow(BridgeAssertionException::class);

    config(['sandbox_environment.bridge.active_kid' => 'broken-kid']);
    config(['sandbox_environment.bridge.private_keys' => ['broken-kid' => 'not-a-valid-secret-key']]);

    try {
        $signer->sign(1, 'POST', '/internal/sso/events');
        $this->fail('Expected BridgeAssertionException');
    } catch (BridgeAssertionException $exception) {
        expect($exception->getMessage())->not->toContain('not-a-valid-secret-key')
            ->and($exception->getMessage())->not->toContain('PRIVATE KEY');
    }

    config(['sandbox_environment.bridge.private_keys' => ['broken-kid' => GatewayKeys::pair()['private']]]);
    config(['sandbox_environment.bridge.issuer' => null]);
    expect(fn () => $signer->sign(1, 'POST', '/internal/sso/events'))
        ->toThrow(BridgeAssertionException::class);
});
