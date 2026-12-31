<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\GatewayKeys;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class, AdminTestHelpers::class);

beforeEach(function (): void {
    $pair = GatewayKeys::configure();

    config([
        'sandbox_environment.environment.name' => 'testing',
        'sandbox_environment.environment.is_sandbox' => false,
        'sandbox_environment.backchannel.enabled' => true,
        'sandbox_environment.portal_url' => 'https://sandbox-portal.example',
        'sandbox_environment.bridge.issuer' => 'https://portal-production.example',
        'sandbox_environment.bridge.audience' => 'sandbox-dashboard-internal',
        'sandbox_environment.bridge.active_kid' => 'bridge-kid-1',
        'sandbox_environment.bridge.private_keys' => ['bridge-kid-1' => $pair['private']],
        'sandbox_environment.bridge.public_keys' => ['bridge-kid-1' => $pair['public']],
        'sandbox_environment.bridge.timeout_seconds' => 2,
    ]);

    Http::preventStrayRequests();
});

/**
 * @param  list<ClientRequest>  $recorded
 * @param  array<string, mixed>  $organizationOverrides
 */
function fakeSandboxHandoffProductionEndpoints(
    array &$recorded,
    ?callable $sandboxResponse = null,
    array $organizationOverrides = [],
): void {
    Http::fake(function (ClientRequest $request) use (&$recorded, $sandboxResponse, $organizationOverrides) {
        $recorded[] = $request;

        if (str_contains($request->url(), '/api/portal/organization')) {
            return Http::response([
                'data' => array_merge([
                    'id' => 10,
                    'name' => 'Org Produksi',
                    'status' => 'active',
                    'code_referal' => '123456',
                ], $organizationOverrides),
            ], 200);
        }

        if (str_ends_with($request->url(), '/internal/sso/handoff/prepare')) {
            if ($sandboxResponse !== null) {
                return $sandboxResponse($request);
            }

            return Http::response([
                'data' => [
                    'handoff_url' => 'https://sandbox-portal.example/auth/handoff',
                    'code' => 'handoff-code-from-sandbox',
                    'expires_at' => now()->addSeconds(60)->toIso8601String(),
                    'sandbox_user_id' => 55,
                    'sandbox_organization_id' => 12,
                ],
            ], 200);
        }

        return Http::response(['error' => 'unexpected'], 500);
    });
}

/**
 * @param  list<ClientRequest>  $recorded
 * @return list<ClientRequest>
 */
function sandboxHandoffPrepareRequestsForTest(array $recorded): array
{
    return array_values(array_filter(
        $recorded,
        static fn (ClientRequest $request): bool => str_ends_with($request->url(), '/internal/sso/handoff/prepare'),
    ));
}

test('external portal user sees the Buka Sandbox button when the backchannel flag is enabled', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded);

    $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/dashboard')->assertOk();

    $response->assertSee('Buka Sandbox')
        ->assertSee(route('portal.sandbox.handoff'));
});

test('external portal member also sees the Buka Sandbox button when enabled', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded);

    $this->actingAsPortalUser('member', 10);

    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertSee('Buka Sandbox')
        ->assertSee(route('portal.sandbox.handoff'));
});

test('Buka Sandbox button is hidden for internal users and when the flag is off', function (): void {
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertDontSee('Buka Sandbox')
        ->assertDontSee(route('portal.sandbox.handoff'));

    config(['sandbox_environment.backchannel.enabled' => false]);
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded);
    $this->actingAsPortalUser('owner', 10);

    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertDontSee('Buka Sandbox')
        ->assertDontSee(route('portal.sandbox.handoff'));

    $this->post('/portal/sandbox/handoff')->assertNotFound();
    expect(sandboxHandoffPrepareRequestsForTest($recorded))->toHaveCount(0);
});

test('Buka Sandbox button is hidden in the sandbox environment', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded);

    $this->actingAsPortalUser('owner', 10);
    $this->app['env'] = 'sandbox';
    config([
        'app.env' => 'sandbox',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
    ]);

    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertDontSee('Buka Sandbox')
        ->assertDontSee(route('portal.sandbox.handoff'));
});

test('clicking Buka Sandbox prepares handoff via bridge assertion and renders auto-submit form', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded);
    $user = $this->actingAsPortalUser('owner', 10, [
        'name' => 'Nama Produksi',
        'email' => 'owner-production@example.test',
    ]);
    $passwordHash = (string) $user->getRawOriginal('password');

    expect($passwordHash)->not->toBeEmpty();

    $response = $this->from('/portal/dashboard')
        ->post('/portal/sandbox/handoff');

    $response->assertOk()
        ->assertSee('sandbox-handoff-form', false)
        ->assertSee('method="POST"', false)
        ->assertSee('action="https://sandbox-portal.example/auth/handoff"', false)
        ->assertSee('name="code"', false)
        ->assertSee('value="handoff-code-from-sandbox"', false)
        ->assertSee('Lanjutkan ke Sandbox')
        ->assertSee('.submit()', false);

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $response->headers->get('Referrer-Policy'))->toBe('no-referrer')
        ->and($response->getContent())->not->toContain($passwordHash)
        ->and($response->getContent())->not->toContain('BEGIN PRIVATE KEY');

    $nonce = (string) $response->viewData('cspNonce');
    expect($nonce)->not->toBeEmpty()
        ->and((string) $response->headers->get('Content-Security-Policy'))
        ->toContain("'nonce-".$nonce."'")
        ->toContain("form-action 'self' https://sandbox-portal.example; frame-ancestors 'none'");

    $prepareRequests = sandboxHandoffPrepareRequestsForTest($recorded);

    expect($prepareRequests)->toHaveCount(1);

    $prepareRequest = $prepareRequests[0];
    $rawBody = $prepareRequest->body();
    $body = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);

    expect($prepareRequest->method())->toBe('POST')
        ->and($prepareRequest->url())->toBe('https://sandbox-portal.example/internal/sso/handoff/prepare')
        ->and($body['request_id'])->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i')
        ->and($body['production_user'])->toBe([
            'id' => $user->id,
            'name' => 'Nama Produksi',
            'email' => 'owner-production@example.test',
            'role' => 'owner',
            'status' => 'active',
            'email_verified' => true,
            'password_hash' => $passwordHash,
        ])
        ->and($body['production_organization'])->toBe([
            'id' => 10,
            'name' => 'Org Produksi',
            'status' => 'active',
            'code_referal' => '123456',
        ]);

    $assertionHeader = $prepareRequest->header('X-Sandbox-Bridge-Assertion');
    $assertion = is_array($assertionHeader) ? ($assertionHeader[0] ?? null) : $assertionHeader;

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();

    $decoded = GatewayKeys::decode((string) $assertion);
    $claims = $decoded['payload'];

    expect($decoded['header']['alg'])->toBe('RS256')
        ->and($decoded['header']['kid'])->toBe('bridge-kid-1')
        ->and($claims['iss'])->toBe('https://portal-production.example')
        ->and($claims['aud'])->toBe('sandbox-dashboard-internal')
        ->and($claims['sub'])->toBe((string) $user->id)
        ->and($claims['htm'])->toBe('POST')
        ->and($claims['htu'])->toBe('/internal/sso/handoff/prepare')
        ->and($claims['body_sha256'])->toBe(hash('sha256', $rawBody));
});

test('shows a safe error when sandbox reports an email conflict', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded, static fn () => Http::response([
        'error' => 'sandbox_email_link_required',
    ], 409));
    $user = $this->actingAsPortalUser('owner', 10);
    $passwordHash = (string) $user->getRawOriginal('password');

    $response = $this->from('/portal/dashboard')
        ->post('/portal/sandbox/handoff');

    $response->assertRedirect('/portal/dashboard')
        ->assertSessionHas('error');

    $error = (string) session('error');

    expect($error)->toContain('penautan')
        ->and($error)->not->toContain($passwordHash)
        ->and($response->getContent())->not->toContain($passwordHash)
        ->and(sandboxHandoffPrepareRequestsForTest($recorded))->toHaveCount(1);
});

test('shows a safe error when sandbox is unavailable or times out', function (string $mode): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded, static function () use ($mode) {
        if ($mode === 'exception') {
            throw new ConnectionException('connection failed with secret detail');
        }

        if ($mode === '503') {
            return Http::response(['message' => 'down with secret detail'], 503);
        }

        return Http::response([
            'error' => 'production_user_inactive',
        ], 409);
    });
    $user = $this->actingAsPortalUser('owner', 10);
    $passwordHash = (string) $user->getRawOriginal('password');

    $response = $this->from('/portal/dashboard')
        ->post('/portal/sandbox/handoff');

    $response->assertRedirect('/portal/dashboard')
        ->assertSessionHas('error');

    $error = (string) session('error');

    expect($error)->not->toContain($passwordHash)
        ->and($error)->not->toContain('secret detail')
        ->and($error)->not->toContain('BEGIN PRIVATE KEY')
        ->and($response->getContent())->not->toContain($passwordHash);
})->with(['exception', '503', 'inactive']);

test('does not call sandbox prepare when the production organization is inactive', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded, null, [
        'status' => 'inactive',
    ]);

    $this->actingAsPortalUser('owner', 10);

    $response = $this->from('/portal/dashboard')
        ->post('/portal/sandbox/handoff');

    $response->assertRedirect('/portal/dashboard')
        ->assertSessionHas('error');

    expect((string) session('error'))->toContain('tidak aktif')
        ->and(sandboxHandoffPrepareRequestsForTest($recorded))->toHaveCount(0);
});

test('rejects malformed sandbox responses without rendering a handoff form', function (string $handoffUrl): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded, static fn () => Http::response([
        'data' => [
            'handoff_url' => $handoffUrl,
            'code' => 'handoff-code',
        ],
    ], 200));

    $this->actingAsPortalUser('owner', 10);

    $response = $this->from('/portal/dashboard')
        ->post('/portal/sandbox/handoff');

    $response->assertRedirect('/portal/dashboard')
        ->assertSessionHas('error');

    expect($response->getContent())->not->toContain('sandbox-handoff-form');
})->with([
    'javascript scheme' => ['javascript:alert(1)'],
    'missing host' => ['https:///auth/handoff'],
]);

test('internal users cannot invoke the handoff route', function (): void {
    $recorded = [];
    fakeSandboxHandoffProductionEndpoints($recorded);

    $this->actingAsFullAdmin('super-admin');

    $this->post('/portal/sandbox/handoff')->assertForbidden();
    expect($recorded)->toHaveCount(0);
});
