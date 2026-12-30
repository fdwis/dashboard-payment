<?php

use App\Models\SandboxOrganizationLink;
use App\Models\SandboxUserLink;
use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\GatewayKeys;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

beforeEach(function (): void {
    $pair = GatewayKeys::configure();

    config([
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'sandbox_environment.service_assertion.issuer' => 'sandbox-dashboard',
        'sandbox_environment.service_assertion.audience' => 'sandbox-gateway-internal',
        'sandbox_environment.service_assertion.active_kid' => 'service-kid-1',
        'sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => $pair['private']],
    ]);

    Http::preventStrayRequests();
});

/**
 * @return array{
 *     sandbox_user: User,
 *     organization_link: SandboxOrganizationLink,
 *     user_link: SandboxUserLink
 * }
 */
function createSandboxLinksAdminFixtureForTest(): array
{
    $sandboxUser = User::factory()->externalOwner(2001)->create([
        'name' => 'Sandbox Linked Account',
        'email' => 'sandbox-linked-account@example.test',
        'remember_token' => 'secret-remember-token',
    ]);

    $organizationLink = SandboxOrganizationLink::query()->create([
        'production_organization_id' => 4001,
        'sandbox_organization_id' => 2001,
    ]);

    $userLink = SandboxUserLink::query()->create([
        'production_user_id' => 5001,
        'production_organization_id' => 4001,
        'sandbox_user_id' => $sandboxUser->id,
        'last_synced_at' => now(),
    ]);

    return [
        'sandbox_user' => $sandboxUser,
        'organization_link' => $organizationLink,
        'user_link' => $userLink,
    ];
}

test('sandbox links page and link action enforce authentication and platform admin sandbox access', function (): void {
    Http::fake();
    $fixture = createSandboxLinksAdminFixtureForTest();

    $this->get('/admin/sandbox-links')->assertRedirect('/login');

    $this->actingAsPortalUser('owner', 10);
    $this->get('/admin/sandbox-links')->assertForbidden();
    $this->post('/admin/sandbox-links', [
        'production_user_id' => 5002,
        'sandbox_user_id' => $fixture['sandbox_user']->id,
    ])->assertForbidden();

    $this->actingAsFullAdmin('staff');
    $this->get('/admin/sandbox-links')->assertForbidden();
    $this->post('/admin/sandbox-links', [
        'production_user_id' => 5002,
        'sandbox_user_id' => $fixture['sandbox_user']->id,
    ])->assertForbidden();

    Http::assertNothingSent();
});

test('sandbox links page is unavailable outside the sandbox environment', function (): void {
    Http::fake();
    $fixture = createSandboxLinksAdminFixtureForTest();
    $this->actingAsFullAdmin('super-admin');
    config([
        'app.env' => 'production',
        'sandbox_environment.environment.name' => 'production',
        'sandbox_environment.environment.is_sandbox' => false,
    ]);

    $this->get('/admin/sandbox-links')->assertNotFound();
    $this->post('/admin/sandbox-links', [
        'production_user_id' => 5002,
        'sandbox_user_id' => $fixture['sandbox_user']->id,
    ])->assertNotFound();
    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertDontSee('Sandbox Links')
        ->assertDontSee(route('admin.sandbox-links.index'));

    Http::assertNothingSent();
});

test('platform admin sandbox sees sandbox links menu, mappings, and safe data without secrets', function (): void {
    Http::fake();
    $fixture = createSandboxLinksAdminFixtureForTest();
    $passwordHash = (string) $fixture['sandbox_user']->getRawOriginal('password');

    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Sandbox Links')
        ->assertSee(route('admin.sandbox-links.index'));

    $response = $this->get('/admin/sandbox-links')->assertOk();

    $response->assertSee('Sandbox Links')
        ->assertSee('Mapping Organisasi')
        ->assertSee('Mapping User')
        ->assertSee('4001')
        ->assertSee('2001')
        ->assertSee('5001')
        ->assertSee('Sandbox Linked Account')
        ->assertSee('sandbox-linked-account@example.test')
        ->assertSee(route('admin.sandbox-links.store'))
        ->assertDontSee($passwordHash)
        ->assertDontSee('secret-remember-token');

    expect($response->getContent())->not->toContain($passwordHash)
        ->and($response->getContent())->not->toContain('secret-remember-token');

    Http::assertNothingSent();
});

test('platform admin staff does not see sandbox links menu', function (): void {
    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/dashboard')
        ->assertOk()
        ->assertDontSee('Sandbox Links')
        ->assertDontSee(route('admin.sandbox-links.index'));
});

test('platform admin sandbox links account via gateway users/link with service assertion', function (): void {
    $recorded = [];
    $sandboxUser = User::factory()->externalOwner(2001)->create([
        'name' => 'Linked Sandbox Account',
    ]);
    Http::fake(function (ClientRequest $request) use (&$recorded, $sandboxUser) {
        $recorded[] = $request;

        return Http::response([
            'data' => [
                'production_user_id' => 5001,
                'sandbox_user_id' => $sandboxUser->id,
                'production_organization_id' => 4001,
                'sandbox_organization_id' => 2001,
                'last_synced_at' => now()->toIso8601String(),
            ],
        ], 200);
    });

    $this->actingAsFullAdmin('super-admin');
    $payload = [
        'production_user_id' => 5001,
        'sandbox_user_id' => $sandboxUser->id,
        'production_organization_id' => 4001,
    ];

    $response = $this->from('/admin/sandbox-links')->post('/admin/sandbox-links', $payload);

    $response->assertRedirect('/admin/sandbox-links')
        ->assertSessionHas('status', 'Akun sandbox berhasil ditautkan.');

    $link = SandboxUserLink::query()->where('production_user_id', 5001)->firstOrFail();

    expect((int) $link->production_organization_id)->toBe(4001)
        ->and((int) $link->sandbox_user_id)->toBe($sandboxUser->id)
        ->and($recorded)->toHaveCount(1);

    $request = $recorded[0];
    $rawBody = $request->body();

    expect($request->method())->toBe('POST')
        ->and($request->url())->toBe('http://gateway.test/api/internal/sso/users/link')
        ->and(json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR))->toBe($payload);

    $assertionHeader = $request->header('X-Sandbox-Service-Assertion');
    $assertion = is_array($assertionHeader) ? ($assertionHeader[0] ?? null) : $assertionHeader;

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();

    $decoded = GatewayKeys::decode((string) $assertion);
    $claims = $decoded['payload'];

    expect($decoded['header']['alg'])->toBe('RS256')
        ->and($decoded['header']['kid'])->toBe('service-kid-1')
        ->and($claims['iss'])->toBe('sandbox-dashboard')
        ->and($claims['aud'])->toBe('sandbox-gateway-internal')
        ->and($claims['sub'])->toBe('sandbox-dashboard')
        ->and($claims['htm'])->toBe('POST')
        ->and($claims['htu'])->toBe('/api/internal/sso/users/link')
        ->and($claims['body_sha256'])->toBe(hash('sha256', $rawBody));
});

test('gateway users/link request omits production organization id when not provided', function (): void {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(['data' => ['production_user_id' => 5001, 'sandbox_user_id' => 901]], 200);
    });

    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/sandbox-links')
        ->post('/admin/sandbox-links', [
            'production_user_id' => 5001,
            'sandbox_user_id' => 901,
        ])
        ->assertRedirect('/admin/sandbox-links')
        ->assertSessionHas('status', 'Akun sandbox berhasil ditautkan.');

    expect($recorded)->toHaveCount(1)
        ->and(json_decode($recorded[0]->body(), true, 512, JSON_THROW_ON_ERROR))->toBe([
            'production_user_id' => 5001,
            'sandbox_user_id' => 901,
        ]);
});

test('conflicting or duplicate sandbox links are rejected with safe message', function (): void {
    Http::fake([
        'http://gateway.test/api/internal/sso/users/link' => Http::response([
            'message' => 'Production user is already linked to a sandbox user. secret-detail',
        ], 409),
    ]);

    $this->actingAsFullAdmin('super-admin');

    $response = $this->from('/admin/sandbox-links')->post('/admin/sandbox-links', [
        'production_user_id' => 5001,
        'sandbox_user_id' => 901,
    ]);

    $response->assertRedirect('/admin/sandbox-links')
        ->assertSessionHas('error');

    $error = (string) session('error');

    expect($error)->toContain('sudah tertaut')
        ->and($error)->not->toContain('secret-detail')
        ->and(SandboxUserLink::query()->count())->toBe(0);
});

test('gateway sandbox link failures return safe messages without leaking secrets', function (int $status, string $expectedMessagePart): void {
    Http::fake([
        'http://gateway.test/api/internal/sso/users/link' => Http::response([
            'message' => 'gateway failure secret-detail',
            'error' => 'secret-code',
        ], $status),
    ]);

    $this->actingAsFullAdmin('super-admin');

    $response = $this->from('/admin/sandbox-links')->post('/admin/sandbox-links', [
        'production_user_id' => 5001,
        'sandbox_user_id' => 901,
    ]);

    $response->assertRedirect('/admin/sandbox-links')
        ->assertSessionHas('error');

    expect((string) session('error'))->toContain($expectedMessagePart)
        ->and((string) session('error'))->not->toContain('secret-detail')
        ->and((string) session('error'))->not->toContain('secret-code');
})->with([
    'not found' => [404, 'tidak ditemukan'],
    'validation failed' => [422, 'tidak valid'],
    'unauthorized' => [401, 'tidak diizinkan'],
    'server error' => [500, 'tidak dapat diakses'],
]);

test('sandbox link form validates required ids and rejects extra fields', function (): void {
    Http::fake();
    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/sandbox-links')
        ->post('/admin/sandbox-links', [
            'production_user_id' => 0,
            'sandbox_user_id' => 'invalid',
            'production_organization_id' => 0,
            'extra' => 'value',
        ])
        ->assertRedirect('/admin/sandbox-links')
        ->assertSessionHasErrors([
            'production_user_id',
            'sandbox_user_id',
            'production_organization_id',
        ]);

    Http::assertNothingSent();
});
