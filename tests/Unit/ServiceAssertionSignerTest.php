<?php

use App\Services\Sandbox\ServiceAssertionException;
use App\Services\Sandbox\ServiceAssertionSigner;
use Tests\Support\GatewayKeys;

beforeEach(function () {
    $pair = GatewayKeys::pair();

    config([
        'sandbox_environment.service_assertion.issuer' => 'sandbox-dashboard',
        'sandbox_environment.service_assertion.audience' => 'sandbox-gateway-internal',
        'sandbox_environment.service_assertion.active_kid' => 'service-kid-1',
        'sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => $pair['private']],
    ]);
});

test('service assertion signer creates a valid rs256 jwt with service claims', function () {
    $pair = GatewayKeys::pair();
    $rawBody = "{\n  \"production_organization_id\": 10\n}";
    $assertion = app(ServiceAssertionSigner::class)->sign(
        'post',
        '/api/internal/sso/tenants/ensure',
        'a=1&b=2',
        $rawBody,
    );

    $decoded = GatewayKeys::decode($assertion);
    $now = now()->timestamp;

    expect($decoded['header']['alg'])->toBe('RS256')
        ->and($decoded['header']['kid'])->toBe('service-kid-1')
        ->and($decoded['header']['typ'])->toBe('JWT')
        ->and($decoded['payload']['iss'])->toBe('sandbox-dashboard')
        ->and($decoded['payload']['aud'])->toBe('sandbox-gateway-internal')
        ->and($decoded['payload']['sub'])->toBe('sandbox-dashboard')
        ->and($decoded['payload']['htm'])->toBe('POST')
        ->and($decoded['payload']['htu'])->toBe('/api/internal/sso/tenants/ensure?a=1&b=2')
        ->and($decoded['payload']['body_sha256'])->toBe(hash('sha256', $rawBody))
        ->and($decoded['payload']['iat'])->toBeInt()->toBeGreaterThanOrEqual($now - 1)
        ->and($decoded['payload']['nbf'])->toBe($decoded['payload']['iat'])
        ->and($decoded['payload']['exp'] - $decoded['payload']['iat'])->toBe(60)
        ->and($decoded['payload']['exp'])->toBeLessThanOrEqual($now + 61)
        ->and($decoded['payload']['jti'])->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/')
        ->and(GatewayKeys::verify($assertion, $pair['public']))->toBeTrue();
});

test('service assertion signer supports escaped newline private keys and unique jti', function () {
    $signer = app(ServiceAssertionSigner::class);
    $first = GatewayKeys::decode($signer->sign('POST', '/api/internal/sso/users/ensure'));
    $second = GatewayKeys::decode($signer->sign('POST', '/api/internal/sso/users/ensure'));

    expect($first['payload']['jti'])->not->toBe($second['payload']['jti']);

    $escaped = str_replace(["\r", "\n"], ['\\r', '\\n'], config('sandbox_environment.service_assertion.private_keys.service-kid-1'));
    config(['sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => $escaped]]);

    $assertion = $signer->sign('POST', '/api/internal/sso/users/link');

    expect(GatewayKeys::verify($assertion, GatewayKeys::pair()['public']))->toBeTrue();
});

test('service assertion signer rejects invalid method path and fails closed on invalid config', function () {
    $signer = app(ServiceAssertionSigner::class);

    expect(fn () => $signer->sign('TRACE', '/api/internal/sso/users/ensure'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign('POST', 'api/internal/sso/users/ensure'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign('POST', '/api/internal/sso/users/ensure?x=1'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $signer->sign('POST', 'https://evil.test/x'))->toThrow(InvalidArgumentException::class);

    config(['sandbox_environment.service_assertion.active_kid' => null]);
    expect(fn () => $signer->sign('POST', '/api/internal/sso/users/ensure'))
        ->toThrow(ServiceAssertionException::class);

    config(['sandbox_environment.service_assertion.active_kid' => 'unknown-kid']);
    expect(fn () => $signer->sign('POST', '/api/internal/sso/users/ensure'))
        ->toThrow(ServiceAssertionException::class);

    config(['sandbox_environment.service_assertion.active_kid' => 'broken-kid']);
    config(['sandbox_environment.service_assertion.private_keys' => ['broken-kid' => 'not-a-valid-secret-key']]);

    try {
        $signer->sign('POST', '/api/internal/sso/users/ensure');
        $this->fail('Expected ServiceAssertionException');
    } catch (ServiceAssertionException $exception) {
        expect($exception->getMessage())->not->toContain('not-a-valid-secret-key')
            ->and($exception->getMessage())->not->toContain('PRIVATE KEY');
    }

    config(['sandbox_environment.service_assertion.private_keys' => ['broken-kid' => GatewayKeys::pair()['private']]]);
    config(['sandbox_environment.service_assertion.issuer' => '']);
    expect(fn () => $signer->sign('POST', '/api/internal/sso/users/ensure'))
        ->toThrow(ServiceAssertionException::class);
});
