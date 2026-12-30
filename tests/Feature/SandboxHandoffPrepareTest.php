<?php

use App\Models\SandboxHandoffCode;
use App\Models\SsoAssertionReplay;
use App\Models\User;
use App\Services\Sandbox\BridgeAssertionSigner;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;
use Tests\TestCase;

uses(UsesGatewayDatabase::class);

beforeEach(function (): void {
    $pair = GatewayKeys::pair();

    GatewayKeys::configure();

    config([
        'app.env' => 'sandbox',
        'app.url' => 'https://sandbox-pay.example',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'sandbox_environment.portal_url' => 'https://sandbox-pay.example',
        'sandbox_environment.bridge.issuer' => 'https://pay.example',
        'sandbox_environment.bridge.audience' => 'sandbox-dashboard-internal',
        'sandbox_environment.bridge.active_kid' => 'bridge-kid-1',
        'sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $pair['private']],
        'sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => $pair['public']],
        'sandbox_environment.service_assertion.issuer' => 'sandbox-dashboard',
        'sandbox_environment.service_assertion.audience' => 'sandbox-gateway-internal',
        'sandbox_environment.service_assertion.active_kid' => 'service-kid-1',
        'sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => $pair['private']],
    ]);

    $this->app['env'] = 'sandbox';
    Http::preventStrayRequests();
});

/**
 * @return array<string, mixed>
 */
function sandboxHandoffPayloadForTest(string $requestId, array $overrides = []): array
{
    $payload = [
        'request_id' => $requestId,
        'production_user' => [
            'id' => 123,
            'name' => 'Nama Pengguna',
            'email' => 'handoff-user@example.test',
            'role' => 'owner',
            'status' => 'active',
            'email_verified' => true,
            'password_hash' => password_hash('production-password', PASSWORD_BCRYPT, ['cost' => 10]),
        ],
        'production_organization' => [
            'id' => 10,
            'name' => 'Nama Organisasi',
            'status' => 'active',
            'code_referal' => '123456',
        ],
    ];

    return array_replace_recursive($payload, $overrides);
}

/**
 * @param  array<string, mixed>  $payload
 */
function sendSandboxHandoffPrepareRequest(
    TestCase $test,
    array $payload,
    bool $withAssertion = true,
    ?string $assertion = null,
): TestResponse {
    $target = '/internal/sso/handoff/prepare';
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $headers = [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
    ];

    if ($withAssertion) {
        $assertion ??= app(BridgeAssertionSigner::class)->sign(
            (string) ($payload['production_user']['id'] ?? 1),
            'POST',
            $target,
            '',
            $body,
        );
        $headers['HTTP_X_SANDBOX_BRIDGE_ASSERTION'] = $assertion;
    }

    return $test->call('POST', $target, [], [], [], $headers, $body);
}

function fakeSandboxGatewayHandoffEndpoints(array &$recorded, int $sandboxOrganizationId = 12, int $sandboxUserId = 55, ?callable $usersResponse = null): void
{
    Http::fake(function (ClientRequest $request) use (&$recorded, $sandboxOrganizationId, $sandboxUserId, $usersResponse) {
        $recorded[] = $request;

        if (str_ends_with($request->url(), '/api/internal/sso/tenants/ensure')) {
            return Http::response([
                'data' => [
                    'sandbox_organization_id' => $sandboxOrganizationId,
                    'oauth_client_id' => 'client-uuid',
                    'referral_client_id' => 25,
                    'code_referal' => '123456',
                    'created' => true,
                ],
            ], 200);
        }

        if (str_ends_with($request->url(), '/api/internal/sso/users/ensure')) {
            if ($usersResponse !== null) {
                return $usersResponse($request);
            }

            return Http::response([
                'data' => [
                    'sandbox_user_id' => $sandboxUserId,
                    'sandbox_organization_id' => $sandboxOrganizationId,
                    'organization_role' => 'owner',
                    'status' => 'active',
                    'created' => true,
                ],
            ], 200);
        }

        return Http::response(['error' => 'unexpected'], 500);
    });
}

test('prepares a handoff code, provisions through gateway, syncs sandbox user, and returns valid response', function (): void {
    $recorded = [];
    fakeSandboxGatewayHandoffEndpoints($recorded);
    $payload = sandboxHandoffPayloadForTest((string) Str::uuid());

    $response = sendSandboxHandoffPrepareRequest($this, $payload);

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'handoff_url',
                'code',
                'expires_at',
                'sandbox_user_id',
                'sandbox_organization_id',
            ],
        ])
        ->assertJsonPath('data.handoff_url', 'https://sandbox-pay.example/auth/handoff')
        ->assertJsonPath('data.sandbox_user_id', 55)
        ->assertJsonPath('data.sandbox_organization_id', 12);

    $code = (string) $response->json('data.code');
    expect($code)->toMatch('/^[A-Za-z0-9_-]{43}$/');

    $handoff = SandboxHandoffCode::query()
        ->where('production_request_id', $payload['request_id'])
        ->firstOrFail();

    expect($handoff->code_hash)->toBe(hash('sha256', $code))
        ->and($handoff->code_hash)->not->toBe($code)
        ->and($handoff->production_user_id)->toBe(123)
        ->and($handoff->sandbox_user_id)->toBe(55)
        ->and($handoff->consumed_at)->toBeNull()
        ->and($handoff->expires_at)->not->toBeNull()
        ->and($handoff->expires_at->toIso8601String())->toBe($response->json('data.expires_at'))
        ->and(abs($handoff->expires_at->timestamp - now()->timestamp - 60))->toBeLessThanOrEqual(1);

    $user = User::query()->findOrFail(55);

    expect($user->name)->toBe('Nama Pengguna')
        ->and($user->email)->toBe('handoff-user@example.test')
        ->and($user->account_type)->toBe(User::ACCOUNT_TYPE_EXTERNAL)
        ->and($user->role)->toBeNull()
        ->and($user->organization_id)->toBe(12)
        ->and($user->organization_role)->toBe('owner')
        ->and($user->status)->toBe('active')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->getRawOriginal('password'))->toBe($payload['production_user']['password_hash'])
        ->and(Hash::check('production-password', $user->getRawOriginal('password')))->toBeTrue();

    expect($recorded)->toHaveCount(2)
        ->and($recorded[0]->url())->toBe('http://gateway.test/api/internal/sso/tenants/ensure')
        ->and($recorded[1]->url())->toBe('http://gateway.test/api/internal/sso/users/ensure')
        ->and(json_decode($recorded[0]->body(), true, 512, JSON_THROW_ON_ERROR))->toBe([
            'production_organization_id' => 10,
            'name' => 'Nama Organisasi',
            'code_referal' => '123456',
        ])
        ->and(json_decode($recorded[1]->body(), true, 512, JSON_THROW_ON_ERROR))->toBe([
            'production_user_id' => 123,
            'production_organization_id' => 10,
            'name' => 'Nama Pengguna',
            'email' => 'handoff-user@example.test',
            'organization_role' => 'owner',
            'status' => 'active',
        ]);

    foreach ($recorded as $request) {
        $headers = $request->headers();
        $assertion = null;

        foreach ($headers as $name => $values) {
            if (strcasecmp($name, 'X-Sandbox-Service-Assertion') === 0) {
                $assertion = is_array($values) ? ($values[0] ?? null) : $values;
            }
        }

        expect($assertion)->toBeString()->not->toBeEmpty()
            ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();
    }

    expect($response->getContent())->not->toContain($payload['production_user']['password_hash'])
        ->and(SsoAssertionReplay::query()->count())->toBe(1);
});

test('updates an existing sandbox user and keeps handoff prepare idempotent per request id', function (): void {
    $recorded = [];
    fakeSandboxGatewayHandoffEndpoints($recorded);

    $existing = new User;
    $existing->forceFill([
        'id' => 55,
        'name' => 'Old Sandbox Name',
        'email' => 'old-handoff@example.test',
        'password' => Hash::make('old-password'),
        'email_verified_at' => null,
        'role' => User::ROLE_ADMIN,
        'account_type' => User::ACCOUNT_TYPE_INTERNAL,
        'organization_id' => 99,
        'organization_role' => 'member',
        'status' => 'inactive',
    ])->save();

    $payload = sandboxHandoffPayloadForTest((string) Str::uuid());

    $first = sendSandboxHandoffPrepareRequest($this, $payload);
    $first->assertOk();

    $user = $existing->fresh();

    expect($user->name)->toBe('Nama Pengguna')
        ->and($user->email)->toBe('handoff-user@example.test')
        ->and($user->account_type)->toBe(User::ACCOUNT_TYPE_EXTERNAL)
        ->and($user->role)->toBeNull()
        ->and($user->organization_id)->toBe(12)
        ->and($user->organization_role)->toBe('owner')
        ->and($user->status)->toBe('active')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->getRawOriginal('password'))->toBe($payload['production_user']['password_hash']);

    expect(SandboxHandoffCode::query()->where('production_request_id', $payload['request_id'])->count())->toBe(1);

    $second = sendSandboxHandoffPrepareRequest($this, $payload);
    $second->assertOk()
        ->assertJsonPath('data.sandbox_user_id', 55)
        ->assertJsonPath('data.sandbox_organization_id', 12);

    $firstCode = (string) $first->json('data.code');
    $secondCode = (string) $second->json('data.code');
    $handoff = SandboxHandoffCode::query()->where('production_request_id', $payload['request_id'])->firstOrFail();

    expect(SandboxHandoffCode::query()->where('production_request_id', $payload['request_id'])->count())->toBe(1)
        ->and($handoff->code_hash)->toBe(hash('sha256', $secondCode))
        ->and($secondCode)->not->toBe($firstCode)
        ->and($handoff->consumed_at)->toBeNull();

    $conflictPayload = sandboxHandoffPayloadForTest($payload['request_id'], [
        'production_user' => ['id' => 124, 'email' => 'other-handoff@example.test'],
    ]);

    sendSandboxHandoffPrepareRequest($this, $conflictPayload)
        ->assertStatus(409)
        ->assertExactJson(['error' => 'handoff_request_conflict']);

    expect(SandboxHandoffCode::query()->where('production_request_id', $payload['request_id'])->count())->toBe(1);
});

test('rejects inactive production user or organization without provisioning', function (string $section): void {
    Http::fake();
    $payload = sandboxHandoffPayloadForTest((string) Str::uuid(), $section === 'user'
        ? ['production_user' => ['status' => 'inactive']]
        : ['production_organization' => ['status' => 'inactive']]);

    $response = sendSandboxHandoffPrepareRequest($this, $payload);

    $response->assertStatus(409)
        ->assertExactJson($section === 'user'
            ? ['error' => 'production_user_inactive']
            : ['error' => 'production_organization_inactive']);

    expect(SandboxHandoffCode::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
    Http::assertNothingSent();
})->with(['user', 'organization']);

test('maps gateway sandbox_email_link_required conflict without creating handoff code', function (): void {
    $recorded = [];
    fakeSandboxGatewayHandoffEndpoints($recorded, usersResponse: static fn () => Http::response([
        'error' => 'sandbox_email_link_required',
    ], 409));

    $payload = sandboxHandoffPayloadForTest((string) Str::uuid());
    $response = sendSandboxHandoffPrepareRequest($this, $payload);

    $response->assertStatus(409)
        ->assertExactJson(['error' => 'sandbox_email_link_required']);

    expect($recorded)->toHaveCount(2)
        ->and(SandboxHandoffCode::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0)
        ->and($response->getContent())->not->toContain($payload['production_user']['password_hash']);
});

test('validates payload, requires valid bridge assertion, and rejects replayed assertions', function (): void {
    $recorded = [];
    fakeSandboxGatewayHandoffEndpoints($recorded);

    $invalidPayload = sandboxHandoffPayloadForTest((string) Str::uuid(), [
        'request_id' => 'not-a-uuid',
        'production_user' => [
            'role' => 'super-admin',
            'password_hash' => '',
        ],
        'production_organization' => ['status' => 'deleted'],
    ]);

    sendSandboxHandoffPrepareRequest($this, $invalidPayload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'request_id',
            'production_user.role',
            'production_user.password_hash',
            'production_organization.status',
        ]);

    $validPayload = sandboxHandoffPayloadForTest((string) Str::uuid());

    sendSandboxHandoffPrepareRequest($this, $validPayload, false)
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);

    $body = json_encode($validPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $assertion = app(BridgeAssertionSigner::class)->sign('123', 'POST', '/internal/sso/handoff/prepare', '', $body);

    sendSandboxHandoffPrepareRequest($this, $validPayload, true, $assertion)->assertOk();
    sendSandboxHandoffPrepareRequest($this, $validPayload, true, $assertion)->assertUnauthorized();

    expect($recorded)->toHaveCount(2)
        ->and(SandboxHandoffCode::query()->count())->toBe(1);
});

test('rejects local sandbox email conflicts without creating a handoff code', function (): void {
    $recorded = [];
    fakeSandboxGatewayHandoffEndpoints($recorded, sandboxUserId: 56);

    User::factory()->create(['email' => 'handoff-user@example.test']);
    $payload = sandboxHandoffPayloadForTest((string) Str::uuid());

    sendSandboxHandoffPrepareRequest($this, $payload)
        ->assertStatus(409)
        ->assertExactJson(['error' => 'sandbox_email_link_required']);

    expect(SandboxHandoffCode::query()->count())->toBe(0)
        ->and(User::query()->find(56))->toBeNull();
});

test('uses app url for handoff_url when sandbox portal url is not configured', function (): void {
    $recorded = [];
    fakeSandboxGatewayHandoffEndpoints($recorded);
    config(['sandbox_environment.portal_url' => null, 'app.url' => 'https://portal-sandbox.example']);

    $payload = sandboxHandoffPayloadForTest((string) Str::uuid());

    sendSandboxHandoffPrepareRequest($this, $payload)
        ->assertOk()
        ->assertJsonPath('data.handoff_url', 'https://portal-sandbox.example/auth/handoff');
});
