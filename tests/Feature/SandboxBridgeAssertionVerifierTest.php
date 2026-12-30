<?php

use App\Models\SsoAssertionReplay;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;
use Tests\TestCase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    $pair = GatewayKeys::pair();

    config([
        'sandbox_environment.bridge.issuer' => 'https://pay.example',
        'sandbox_environment.bridge.audience' => 'sandbox-dashboard-internal',
        'sandbox_environment.bridge.active_kid' => 'bridge-kid-1',
        'sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $pair['private']],
        'sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => $pair['public']],
    ]);

    Route::post('/internal/sso/_test', static fn () => response()->json(['ok' => true]))
        ->middleware('sandbox.bridge-assertion');
});

/**
 * @return array{private: string, public: string}
 */
function generateSecondSandboxBridgeKeyPair(): array
{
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

    if ($resource === false || ! openssl_pkey_export($resource, $privateKey, null, $options)) {
        throw new RuntimeException('Unable to generate a second sandbox bridge test key pair.');
    }

    $details = openssl_pkey_get_details($resource);

    if (! is_array($details) || ! isset($details['key'])) {
        throw new RuntimeException('Unable to read second sandbox bridge test public key.');
    }

    return ['private' => $privateKey, 'public' => $details['key']];
}

/**
 * @param  array<string, mixed>  $claims
 */
function sandboxBridgeAssertionForTest(
    array $claims = [],
    string $kid = 'bridge-kid-1',
    ?string $privateKey = null,
    string $algorithm = 'RS256',
    string $method = 'POST',
    string $target = '/internal/sso/_test',
    string $body = '{"hello":"world"}',
): string {
    $now = now()->timestamp;
    $payload = array_merge([
        'iss' => 'https://pay.example',
        'aud' => 'sandbox-dashboard-internal',
        'sub' => '42',
        'iat' => $now,
        'nbf' => $now,
        'exp' => $now + 60,
        'jti' => (string) Str::uuid(),
        'htm' => strtoupper($method),
        'htu' => $target,
        'body_sha256' => hash('sha256', $body),
    ], $claims);

    $encode = static fn (array $data): string => rtrim(strtr(
        base64_encode(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)),
        '+/',
        '-_',
    ), '=');

    $signingInput = $encode(['alg' => $algorithm, 'kid' => $kid, 'typ' => 'JWT']).'.'.$encode($payload);
    $key = $privateKey ?? (string) config('sandbox_environment.bridge.private_keys.bridge-kid-1');
    $signature = '';
    $signed = openssl_sign($signingInput, $signature, $key, OPENSSL_ALGO_SHA256);

    if ($signed !== true) {
        throw new RuntimeException('Unable to sign sandbox bridge test assertion.');
    }

    return $signingInput.'.'.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
}

function callSandboxBridgeTestRoute(
    TestCase $test,
    ?string $token,
    string $body = '{"hello":"world"}',
    string $target = '/internal/sso/_test',
    string $method = 'POST',
): TestResponse {
    $headers = [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
    ];

    if ($token !== null) {
        $headers['HTTP_X_SANDBOX_BRIDGE_ASSERTION'] = $token;
    }

    return $test->call($method, $target, [], [], [], $headers, $body);
}

function assertSandboxBridgeRejected(TestResponse $response): void
{
    $response->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
}

test('accepts a valid bridge assertion and rejects replayed jti values', function (): void {
    $body = '{"hello":"world"}';
    $target = '/internal/sso/_test';
    $now = now()->timestamp;
    $jti = (string) Str::uuid();
    $expiresAt = $now + 60;

    $token = sandboxBridgeAssertionForTest([
        'iat' => $now,
        'nbf' => $now,
        'exp' => $expiresAt,
        'jti' => $jti,
    ], target: $target, body: $body);

    callSandboxBridgeTestRoute($this, $token, $body, $target)
        ->assertOk()
        ->assertExactJson(['ok' => true]);

    $replay = SsoAssertionReplay::query()->first();

    expect($replay)->not->toBeNull()
        ->and($replay->issuer)->toBe('https://pay.example')
        ->and($replay->jti)->toBe($jti)
        ->and($replay->audience)->toBe('sandbox-dashboard-internal')
        ->and($replay->expires_at->timestamp)->toBe($expiresAt)
        ->and($replay->created_at)->not->toBeNull();

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $token, $body, $target));

    expect(SsoAssertionReplay::query()->count())->toBe(1);

    $freshToken = sandboxBridgeAssertionForTest([
        'iat' => $now,
        'nbf' => $now,
        'exp' => $now + 60,
        'jti' => (string) Str::uuid(),
    ], target: $target, body: $body);

    callSandboxBridgeTestRoute($this, $freshToken, $body, $target)->assertOk();
    expect(SsoAssertionReplay::query()->count())->toBe(2);
});

test('rejects invalid bridge claims, headers, signatures, methods, paths, and bodies with generic 401', function (): void {
    $body = '{"hello":"world"}';
    $target = '/internal/sso/_test';
    $now = now()->timestamp;
    $validToken = sandboxBridgeAssertionForTest();

    $invalidClaimCases = [
        'wrong issuer' => [['iss' => 'https://untrusted.example'], 'bridge-kid-1'],
        'wrong audience string' => [['aud' => 'other-audience'], 'bridge-kid-1'],
        'wrong audience array' => [['aud' => ['another-audience']], 'bridge-kid-1'],
        'audience scalar' => [['aud' => 123], 'bridge-kid-1'],
        'invalid subject zero' => [['sub' => '0'], 'bridge-kid-1'],
        'invalid subject text' => [['sub' => 'user-42'], 'bridge-kid-1'],
        'invalid jti' => [['jti' => 'not-a-uuid'], 'bridge-kid-1'],
        'non-v4 jti' => [['jti' => '123e4567-e89b-11d3-a456-426614174000'], 'bridge-kid-1'],
        'expired token' => [[
            'iat' => $now - 60,
            'nbf' => $now - 60,
            'exp' => $now - 10,
        ], 'bridge-kid-1'],
        'future iat' => [[
            'iat' => $now + 6,
            'nbf' => $now + 6,
            'exp' => $now + 66,
        ], 'bridge-kid-1'],
        'future nbf' => [[
            'iat' => $now,
            'nbf' => $now + 6,
            'exp' => $now + 60,
        ], 'bridge-kid-1'],
        'lifetime over 60 seconds' => [[
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 61,
        ], 'bridge-kid-1'],
        'nbf before iat' => [[
            'iat' => $now,
            'nbf' => $now - 1,
            'exp' => $now + 60,
        ], 'bridge-kid-1'],
        'exp before nbf' => [[
            'iat' => $now - 60,
            'nbf' => $now - 10,
            'exp' => $now - 20,
        ], 'bridge-kid-1'],
        'missing body hash' => [['body_sha256' => null], 'bridge-kid-1'],
        'uppercase body hash' => [['body_sha256' => strtoupper(hash('sha256', $body))], 'bridge-kid-1'],
        'wrong body hash' => [['body_sha256' => hash('sha256', 'different-body')], 'bridge-kid-1'],
    ];

    foreach ($invalidClaimCases as [$claims, $keyId]) {
        assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
            $this,
            sandboxBridgeAssertionForTest($claims, $keyId),
            $body,
            $target,
        ));
    }

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
        $this,
        sandboxBridgeAssertionForTest([], 'unknown-key'),
        $body,
        $target,
    ));

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
        $this,
        sandboxBridgeAssertionForTest([], 'bridge-kid-1', null, 'HS256'),
        $body,
        $target,
    ));

    $segments = explode('.', $validToken);
    $segments[2] = ($segments[2][0] === 'a' ? 'b' : 'a').substr($segments[2], 1);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, implode('.', $segments), $body, $target));

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, 'not-a-valid-jwt', $body, $target));
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, null, $body, $target));

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
        $this,
        sandboxBridgeAssertionForTest([], target: $target, body: '{"hello":"tampered"}'),
        $body,
        $target,
    ));

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
        $this,
        sandboxBridgeAssertionForTest([], method: 'GET', target: $target, body: $body),
        $body,
        $target,
    ));

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
        $this,
        sandboxBridgeAssertionForTest([], target: '/internal/sso/other', body: $body),
        $body,
        $target,
    ));

    assertSandboxBridgeRejected(callSandboxBridgeTestRoute(
        $this,
        sandboxBridgeAssertionForTest([], target: $target.'?source=original', body: $body),
        $body,
        $target.'?source=tampered',
    ));

    expect(SsoAssertionReplay::query()->count())->toBe(0);
});

test('accepts assertions within the approved clock skew window and lifetime boundary', function (): void {
    $body = '{"hello":"world"}';
    $target = '/internal/sso/_test';
    $now = now()->timestamp;

    $futureSkewToken = sandboxBridgeAssertionForTest([
        'iat' => $now + 4,
        'nbf' => $now + 4,
        'exp' => $now + 64,
    ], target: $target, body: $body);
    callSandboxBridgeTestRoute($this, $futureSkewToken, $body, $target)
        ->assertOk()
        ->assertExactJson(['ok' => true]);

    $expiredSkewToken = sandboxBridgeAssertionForTest([
        'iat' => $now - 60,
        'nbf' => $now - 60,
        'exp' => $now - 4,
    ], target: $target, body: $body);
    callSandboxBridgeTestRoute($this, $expiredSkewToken, $body, $target)
        ->assertOk()
        ->assertExactJson(['ok' => true]);

    expect(SsoAssertionReplay::query()->count())->toBe(2);
});

test('supports bridge key rotation with two public keys selected by jwt kid', function (): void {
    $firstPair = GatewayKeys::pair();
    $secondPair = generateSecondSandboxBridgeKeyPair();
    $body = '{"hello":"world"}';
    $target = '/internal/sso/_test';

    config([
        'sandbox_environment.bridge.public_keys' => [
            'bridge-kid-1' => $firstPair['public'],
            'bridge-kid-2' => $secondPair['public'],
        ],
    ]);

    $oldToken = sandboxBridgeAssertionForTest([], 'bridge-kid-1', $firstPair['private'], target: $target, body: $body);
    callSandboxBridgeTestRoute($this, $oldToken, $body, $target)->assertOk();

    $newToken = sandboxBridgeAssertionForTest([], 'bridge-kid-2', $secondPair['private'], target: $target, body: $body);
    callSandboxBridgeTestRoute($this, $newToken, $body, $target)->assertOk();

    $oldKeyWithNewKid = sandboxBridgeAssertionForTest([], 'bridge-kid-2', $firstPair['private'], target: $target, body: $body);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $oldKeyWithNewKid, $body, $target));

    $newKeyWithOldKid = sandboxBridgeAssertionForTest([], 'bridge-kid-1', $secondPair['private'], target: $target, body: $body);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $newKeyWithOldKid, $body, $target));

    expect(SsoAssertionReplay::query()->count())->toBe(2);
});

test('fails closed when bridge verifier key or audience configuration is invalid', function (): void {
    $body = '{"hello":"world"}';
    $target = '/internal/sso/_test';
    $token = sandboxBridgeAssertionForTest([], target: $target, body: $body);

    config(['sandbox_environment.bridge.public_keys' => []]);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $token, $body, $target));

    config(['sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => 'not-a-public-key']]);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $token, $body, $target));

    config([
        'sandbox_environment.bridge.public_keys' => [
            'bridge-kid-1' => GatewayKeys::pair()['public'],
            'broken-kid' => 'not-a-public-key',
        ],
    ]);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $token, $body, $target));

    config(['sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => GatewayKeys::pair()['public']]]);
    config(['sandbox_environment.bridge.issuer' => '']);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $token, $body, $target));

    config(['sandbox_environment.bridge.issuer' => 'https://pay.example']);
    config(['sandbox_environment.bridge.audience' => '']);
    assertSandboxBridgeRejected(callSandboxBridgeTestRoute($this, $token, $body, $target));

    expect(SsoAssertionReplay::query()->count())->toBe(0);
});
