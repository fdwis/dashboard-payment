<?php

use App\Models\User;
use App\Services\Admin\AdminGatewayService;
use App\Services\Gateway\GatewayException;
use App\Services\Portal\PortalGatewayService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\GatewayKeys;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

beforeEach(function () {
    GatewayKeys::configure();
});

test('admin gateway service forwards requests for active internal users', function () {
    $recorded = null;

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded = $request;

        return Http::response(['data' => ['items' => []]], 200);
    });

    $actor = User::factory()->internalAdmin()->create();

    $response = app(AdminGatewayService::class)->get($actor, '/organizations', ['filter' => 'active']);

    expect($response->status)->toBe(200);
    expect($recorded->url())->toBe('http://gateway.test/api/admin/organizations?filter=active');
    expect($recorded->method())->toBe('GET');

    $assertion = $recorded->header('X-Dashboard-Assertion')[0];
    expect(GatewayKeys::decode($assertion)['payload']['sub'])->toBe((string) $actor->id);

    Http::fake(fn () => Http::response(['data' => ['ok' => true]], 200));

    app(AdminGatewayService::class)->post($actor, '/organizations', ['name' => 'Tenant Baru']);

    Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
        && $request->url() === 'http://gateway.test/api/admin/organizations'
        && $request->body() === '{"name":"Tenant Baru"}');
});

test('admin gateway service rejects non internal and inactive actors', function () {
    Http::fake();

    $service = app(AdminGatewayService::class);

    $owner = User::factory()->externalOwner(3)->create();
    expect(fn () => $service->get($owner, '/organizations'))->toThrow(AuthorizationException::class);

    $inactive = User::factory()->internalAdmin()->inactive()->create();
    expect(fn () => $service->get($inactive, '/organizations'))->toThrow(AuthorizationException::class);

    $invalidRole = User::factory()->create([
        'account_type' => User::ACCOUNT_TYPE_INTERNAL,
        'role' => 'unknown',
    ]);
    expect(fn () => $service->get($invalidRole, '/organizations'))->toThrow(AuthorizationException::class);

    expect(fn () => $service->get(User::factory()->internalAdmin()->create(), 'organizations'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $service->get(User::factory()->internalAdmin()->create(), '/organizations?x=1'))->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
});

test('portal gateway service prefixes endpoints and requires a valid external tenant actor', function () {
    $recorded = null;

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded = $request;

        return Http::response(['data' => ['organization' => ['id' => 10]]], 200);
    });

    $owner = User::factory()->externalOwner(10)->create();
    $response = app(PortalGatewayService::class)->get($owner, '/organization');

    expect($response->status)->toBe(200);
    expect($recorded->url())->toBe('http://gateway.test/api/portal/organization');
    expect($recorded->method())->toBe('GET');

    $assertion = $recorded->header('X-Dashboard-Assertion')[0];
    expect(GatewayKeys::decode($assertion)['payload']['sub'])->toBe((string) $owner->id);

    Http::fake(fn () => Http::response(['data' => ['ok' => true]], 200));

    app(PortalGatewayService::class)->post($owner, '/referral-notify-configs', ['name' => 'Config Saya']);

    Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
        && $request->url() === 'http://gateway.test/api/portal/referral-notify-configs'
        && $request->body() === '{"name":"Config Saya"}');
});

test('portal gateway service rejects internal and invalid external actors and does not inject organization id', function () {
    $recorded = null;

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded = $request;

        return Http::response(['data' => []], 200);
    });

    $service = app(PortalGatewayService::class);

    $internal = User::factory()->internalSuperAdmin()->create();
    expect(fn () => $service->get($internal, '/organization'))->toThrow(AuthorizationException::class);

    $missingOrg = User::factory()->externalOwner(3)->create(['organization_id' => null]);
    expect(fn () => $service->get($missingOrg, '/organization'))->toThrow(AuthorizationException::class);

    $invalidRole = User::factory()->externalOwner(3)->create(['organization_role' => 'unknown']);
    expect(fn () => $service->get($invalidRole, '/organization'))->toThrow(AuthorizationException::class);

    $owner = User::factory()->externalOwner(10)->create();
    $service->post($owner, '/ip-whitelists', ['cidr' => '10.0.0.0/24', 'label' => 'Office']);

    expect($recorded->body())->toBe('{"cidr":"10.0.0.0/24","label":"Office"}');
    expect($recorded->body())->not->toContain('organization_id');
    expect($recorded->url())->not->toContain('organization_id');
});

test('admin domain service propagates mapped gateway conflict exception', function () {
    Http::fake(fn () => Http::response(['message' => 'Kode referal terkunci.'], 409));

    $actor = User::factory()->internalSuperAdmin()->create();

    try {
        app(AdminGatewayService::class)->patch($actor, '/referral-clients/1', ['code_referal' => '123456']);
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('conflict');
        expect($exception->getMessage())->toBe('Kode referal terkunci.');
        expect($exception->statusCode)->toBe(409);
    }
});

test('portal domain service propagates mapped gateway unauthorized exception', function () {
    Http::fake(fn () => Http::response(['message' => 'Unauthorized'], 401));

    $owner = User::factory()->externalOwner(10)->create();

    try {
        app(PortalGatewayService::class)->get($owner, '/notify-logs');
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('unauthenticated');
        expect($exception->statusCode)->toBe(401);
    }
});
