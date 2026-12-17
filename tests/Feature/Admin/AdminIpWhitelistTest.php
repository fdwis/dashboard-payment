<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('staff can view ip whitelist but cannot mutate', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/admin/ip-whitelists/1')) {
            return Http::response(['data' => ['id' => 1, 'cidr' => '10.0.0.0/24', 'label' => 'Office', 'status' => 'active', 'enforcement_active' => false]], 200);
        }

        return Http::response(['data' => [['id' => 1, 'cidr' => '10.0.0.0/24', 'label' => 'Office', 'status' => 'active']]], 200);
    });
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/ip-whitelists')->assertOk()->assertSee('10.0.0.0/24')->assertSee('enforcement_active: false');
    $this->get('/admin/ip-whitelists/1')->assertOk()->assertSee('Penegakan IP whitelist belum aktif');

    $this->post('/admin/ip-whitelists', ['cidr' => '10.0.0.0/24'])->assertForbidden();
    $this->patch('/admin/ip-whitelists/1', ['cidr' => '10.0.0.0/24'])->assertForbidden();
    $this->delete('/admin/ip-whitelists/1')->assertForbidden();
});

test('super admin can create update and revoke canonical ip whitelist entries', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'POST') {
            return Http::response(['data' => ['id' => 4]], 201);
        }

        if ($request->method() === 'GET') {
            return Http::response(['data' => ['id' => 4, 'cidr' => '10.0.0.0/24', 'label' => 'Office', 'status' => 'active', 'enforcement_active' => false]], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/ip-whitelists/create')->assertOk();
    $this->post('/admin/ip-whitelists', ['cidr' => '10.0.0.7/24', 'label' => 'Office'])->assertRedirect('/admin/ip-whitelists/4');

    $this->get('/admin/ip-whitelists/4')->assertOk()->assertSee('10.0.0.0/24');

    $this->patch('/admin/ip-whitelists/4', ['cidr' => '192.168.1.9/24', 'label' => 'Kantor'])->assertRedirect('/admin/ip-whitelists/4');
    $this->delete('/admin/ip-whitelists/4')->assertRedirect('/admin/ip-whitelists');

    $create = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'POST');
    expect(json_decode($create->body(), true))->toBe(['cidr' => '10.0.0.0/24', 'label' => 'Office']);
    $update = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'PATCH');
    expect(json_decode($update->body(), true))->toBe(['cidr' => '192.168.1.0/24', 'label' => 'Kantor']);
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->method() === 'DELETE' && $request->url() === 'http://gateway.test/api/admin/ip-whitelists/4'))->toBeTrue();
});

test('ip whitelist rejects invalid cidr', function () {
    Http::fake();
    $this->actingAsFullAdmin('super-admin');

    $this->from('/admin/ip-whitelists/create')
        ->post('/admin/ip-whitelists', ['cidr' => '10.0.0.0/33', 'label' => 'Office'])
        ->assertSessionHasErrors('cidr');

    Http::assertNothingSent();
});
