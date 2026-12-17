<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

test('all external roles can view oauth client metadata with escaped output', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [
                'client_id' => 'client-1',
                'name' => '<b>Client</b> A',
                'status' => 'active',
                'grant_type' => 'client_credentials',
            ],
        ], 200);
    });

    $this->actingAsPortalUser('owner', 10);
    $ownerResponse = $this->get('/portal/oauth-client')->assertOk();
    $ownerResponse->assertSee('client-1');
    $ownerResponse->assertSee('&lt;b&gt;Client&lt;/b&gt; A', false);
    $ownerResponse->assertDontSee('<b>Client</b> A', false);
    $ownerResponse->assertSee('action="'.route('portal.oauth-client.update').'"', false);
    $ownerResponse->assertSee(route('portal.oauth-client.regenerate-secret'));

    $this->actingAsPortalUser('admin', 10);
    $adminResponse = $this->get('/portal/oauth-client')->assertOk();
    $adminResponse->assertSee('client-1');
    $adminResponse->assertDontSeeText('Ubah Nama Client');
    $adminResponse->assertDontSeeText('Regenerasi Secret');
    $adminResponse->assertDontSee('action="'.route('portal.oauth-client.update').'"', false);
    $adminResponse->assertDontSee(route('portal.oauth-client.regenerate-secret'));

    $this->actingAsPortalUser('member', 10);
    $memberResponse = $this->get('/portal/oauth-client')->assertOk();
    $memberResponse->assertSee('client-1');
    $memberResponse->assertDontSeeText('Ubah Nama Client');
    $memberResponse->assertDontSeeText('Regenerasi Secret');
    $memberResponse->assertDontSee('action="'.route('portal.oauth-client.update').'"', false);
    $memberResponse->assertDontSee(route('portal.oauth-client.regenerate-secret'));

    expect($recorded)->toHaveCount(3);
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && $request->url() === 'http://gateway.test/api/portal/oauth-client'
        && $request->body() === ''))->toBeTrue();
});

test('oauth client mutations are restricted to owner', function () {
    Http::fake();

    $this->actingAsPortalUser('admin', 10);
    $this->patch('/portal/oauth-client', ['name' => 'Client Baru'])->assertForbidden();
    $this->post('/portal/oauth-client/regenerate-secret')->assertForbidden();

    $this->actingAsPortalUser('member', 10);
    $this->patch('/portal/oauth-client', ['name' => 'Client Baru'])->assertForbidden();
    $this->post('/portal/oauth-client/regenerate-secret')->assertForbidden();

    Http::assertNothingSent();
});

test('owner updates oauth client and regenerate secret is shown once', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'PATCH') {
            return Http::response(['data' => ['client_id' => 'client-1', 'name' => 'Client Baru']], 200);
        }

        if ($request->method() === 'POST') {
            return Http::response(['data' => ['client_id' => 'client-1', 'client_secret' => 'oauth-secret-once']], 200);
        }

        return Http::response([
            'data' => [
                'client_id' => 'client-1',
                'name' => 'Client Baru',
                'status' => 'active',
                'grant_type' => 'client_credentials',
            ],
        ], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $this->patch('/portal/oauth-client', ['name' => 'Client Baru', 'organization_id' => 999])
        ->assertRedirect('/portal/oauth-client')
        ->assertSessionHas('status', 'OAuth client berhasil diperbarui.');

    $this->post('/portal/oauth-client/regenerate-secret', ['client_id' => 'other-client'])
        ->assertRedirect('/portal/oauth-client')
        ->assertSessionHas('status', 'Secret OAuth client berhasil diregenerasi.');

    $this->get('/portal/oauth-client')
        ->assertOk()
        ->assertSee('oauth-secret-once');

    $this->get('/portal/oauth-client')
        ->assertOk()
        ->assertDontSee('oauth-secret-once');

    $patch = collect($recorded)->first(fn (ClientRequest $request): bool => $request->method() === 'PATCH');
    expect($patch->url())->toBe('http://gateway.test/api/portal/oauth-client');
    expect(json_decode($patch->body(), true))->toBe(['name' => 'Client Baru']);

    $regenerate = collect($recorded)->first(fn (ClientRequest $request): bool => $request->method() === 'POST');
    expect($regenerate->url())->toBe('http://gateway.test/api/portal/oauth-client/regenerate-secret');
    expect($regenerate->body())->toBe('');

    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'organization_id')
        && ! str_contains($request->body(), 'organization_id')
        && ! str_contains($request->body(), 'other-client')))->toBeTrue();
});

test('oauth client validates name locally', function () {
    Http::fake();
    $this->actingAsPortalUser('owner', 10);

    $this->from('/portal/oauth-client')
        ->patch('/portal/oauth-client', ['name' => ''])
        ->assertRedirect('/portal/oauth-client')
        ->assertSessionHasErrors('name');

    Http::assertNothingSent();
});

test('oauth client maps gateway validation and conflict errors', function () {
    $calls = 0;
    Http::fake(function (ClientRequest $request) use (&$calls) {
        $calls++;

        if ($calls === 1) {
            return Http::response([
                'message' => 'Nama tidak valid.',
                'errors' => ['name' => ['Nama tidak valid.']],
            ], 422);
        }

        return Http::response(['message' => 'Konflik nama client.'], 409);
    });
    $this->actingAsPortalUser('owner', 10);

    $this->from('/portal/oauth-client')
        ->patch('/portal/oauth-client', ['name' => 'Duplikat'])
        ->assertRedirect('/portal/oauth-client')
        ->assertSessionHasErrors('name');

    $this->from('/portal/oauth-client')
        ->patch('/portal/oauth-client', ['name' => 'Konflik'])
        ->assertRedirect('/portal/oauth-client')
        ->assertSessionHas('error', 'Konflik nama client.');
});

test('revoked oauth client hides edit and regenerate actions for owner', function () {
    Http::fake(function () {
        return Http::response([
            'data' => [
                'client_id' => 'client-1',
                'name' => 'Client A',
                'status' => 'revoked',
                'grant_type' => 'client_credentials',
            ],
        ], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/oauth-client')->assertOk();
    $response->assertSee('tidak dapat diubah atau diregenerasi', false);
    $response->assertDontSeeText('Ubah Nama Client');
    $response->assertDontSeeText('Regenerasi Secret');
    $response->assertDontSee('action="'.route('portal.oauth-client.update').'"', false);
    $response->assertDontSee(route('portal.oauth-client.regenerate-secret'));
});
