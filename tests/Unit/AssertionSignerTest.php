<?php

use App\Models\User;
use App\Services\Gateway\AssertionSigner;
use App\Services\Gateway\GatewayConfigurationException;
use Tests\Support\GatewayKeys;

beforeEach(function () {
    GatewayKeys::configure();
});

function unsignedUser(int $id = 7): User
{
    $user = new User;
    $user->id = $id;
    $user->email = 'actor@example.test';
    $user->account_type = User::ACCOUNT_TYPE_INTERNAL;
    $user->role = User::ROLE_SUPER_ADMIN;
    $user->status = User::STATUS_ACTIVE;

    return $user;
}

test('assertion signer creates a valid rs256 jwt with required claims', function () {
    $user = unsignedUser(42);
    $signer = app(AssertionSigner::class);

    $assertion = $signer->sign($user, 'get', '/api/admin/organizations', '', '');
    $decoded = GatewayKeys::decode($assertion);
    $now = now()->timestamp;

    expect($decoded['header']['alg'])->toBe('RS256');
    expect($decoded['header']['kid'])->toBe('test-kid');
    expect($decoded['header']['typ'])->toBe('JWT');

    expect($decoded['payload']['iss'])->toBe('dashboard-payment');
    expect($decoded['payload']['aud'])->toBe('payment-gateway');
    expect($decoded['payload']['sub'])->toBe('42');
    expect($decoded['payload']['htm'])->toBe('GET');
    expect($decoded['payload']['htu'])->toBe('/api/admin/organizations');
    expect($decoded['payload']['body_sha256'])->toBe(hash('sha256', ''));
    expect($decoded['payload']['iat'])->toBeInt()->toBeGreaterThanOrEqual($now - 1);
    expect($decoded['payload']['nbf'])->toBe($decoded['payload']['iat']);
    expect($decoded['payload']['exp'] - $decoded['payload']['iat'])->toBe(60);
    expect($decoded['payload']['exp'])->toBeLessThanOrEqual($now + 61);
    expect($decoded['payload']['jti'])->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/');

    expect(GatewayKeys::verify($assertion))->toBeTrue();
});

test('assertion signer binds exact method path raw query and body hash', function () {
    $user = unsignedUser(15);
    $signer = app(AssertionSigner::class);
    $rawQuery = 'b=2&a=1&search=a%20b&filter[]=x';
    $rawBody = "{\n  \"name\": \"Budi / Ü\",\n  \"amount\": 1000\n}";

    $assertion = $signer->sign($user, 'post', '/api/admin/organizations', $rawQuery, $rawBody);
    $decoded = GatewayKeys::decode($assertion);

    expect($decoded['payload']['htm'])->toBe('POST');
    expect($decoded['payload']['htu'])->toBe('/api/admin/organizations?'.$rawQuery);
    expect($decoded['payload']['body_sha256'])->toBe(hash('sha256', $rawBody));
    expect(GatewayKeys::verify($assertion))->toBeTrue();

    $differentBody = GatewayKeys::decode($signer->sign($user, 'post', '/api/admin/organizations', $rawQuery, '{"amount":1000}'));
    expect($differentBody['payload']['body_sha256'])->toBe(hash('sha256', '{"amount":1000}'));
    expect($differentBody['payload']['body_sha256'])->not->toBe($decoded['payload']['body_sha256']);
});

test('assertion signer generates unique jti per assertion and respects ttl bounds', function () {
    $user = unsignedUser();
    $signer = app(AssertionSigner::class);

    $first = GatewayKeys::decode($signer->sign($user, 'GET', '/api/portal/organization'));
    $second = GatewayKeys::decode($signer->sign($user, 'GET', '/api/portal/organization'));

    expect($first['payload']['jti'])->not->toBe($second['payload']['jti']);

    config(['gateway.assertion.ttl_seconds' => 120]);
    $capped = GatewayKeys::decode($signer->sign($user, 'GET', '/api/portal/organization'));
    expect($capped['payload']['exp'] - $capped['payload']['iat'])->toBe(60);

    config(['gateway.assertion.ttl_seconds' => 30]);
    $custom = GatewayKeys::decode($signer->sign($user, 'GET', '/api/portal/organization'));
    expect($custom['payload']['exp'] - $custom['payload']['iat'])->toBe(30);
});

test('assertion signer rejects invalid method path and subject', function () {
    $user = unsignedUser();
    $signer = app(AssertionSigner::class);

    expect(fn () => $signer->sign($user, 'TRACE', '/api/admin/organizations'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $signer->sign($user, 'GET', 'api/admin/organizations'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $signer->sign($user, 'GET', '/api/admin/organizations?x=1'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $signer->sign($user, 'GET', 'https://evil.test/api'))->toThrow(InvalidArgumentException::class);

    $invalidUser = new User;
    $invalidUser->id = 0;

    expect(fn () => $signer->sign($invalidUser, 'GET', '/api/admin/organizations'))->toThrow(InvalidArgumentException::class);
});

test('assertion signer fails closed on invalid configuration without leaking key material', function () {
    $user = unsignedUser();
    $signer = app(AssertionSigner::class);

    config(['gateway.assertion.active_kid' => null]);
    expect(fn () => $signer->sign($user, 'GET', '/api/admin/organizations'))
        ->toThrow(GatewayConfigurationException::class);

    config(['gateway.assertion.active_kid' => 'unknown-kid']);
    expect(fn () => $signer->sign($user, 'GET', '/api/admin/organizations'))
        ->toThrow(GatewayConfigurationException::class);

    config([
        'gateway.assertion.active_kid' => 'broken-kid',
        'gateway.assertion.private_keys' => ['broken-kid' => 'not-a-valid-pem-secret'],
    ]);

    try {
        $signer->sign($user, 'GET', '/api/admin/organizations');
        $this->fail('Expected GatewayConfigurationException');
    } catch (GatewayConfigurationException $exception) {
        expect($exception->getMessage())->not->toContain('not-a-valid-pem-secret');
        expect($exception->getMessage())->not->toContain('PRIVATE KEY');
    }
});
