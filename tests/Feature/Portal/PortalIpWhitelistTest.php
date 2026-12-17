<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

test('member can read ip whitelist with enforcement notice but cannot mutate', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if (str_ends_with($request->url(), '/api/portal/ip-whitelists/1')) {
            return Http::response(['data' => [
                'id' => 1,
                'cidr' => '10.0.0.0/24',
                'label' => '<script>Office</script>',
                'status' => 'active',
                'enforcement_active' => false,
            ]], 200);
        }

        return Http::response([
            'data' => [[
                'id' => 1,
                'cidr' => '10.0.0.0/24',
                'label' => '<script>Office</script>',
                'status' => 'active',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
            'enforcement_active' => false,
        ], 200);
    });
    $this->actingAsPortalUser('member', 10);

    $index = $this->get('/portal/ip-whitelists?search=Office&status=active')->assertOk();
    $index->assertSee('10.0.0.0/24');
    $index->assertSee('&lt;script&gt;Office&lt;/script&gt;', false);
    $index->assertDontSee('<script>Office</script>', false);
    $index->assertSee('enforcement_active: false');
    $index->assertSee('Penegakan IP whitelist belum aktif');
    $index->assertDontSee(route('portal.ip-whitelists.create'));

    $detail = $this->get('/portal/ip-whitelists/1')->assertOk();
    $detail->assertSee('Penegakan IP whitelist belum aktif');
    $detail->assertSee('enforcement_active: false');
    $detail->assertDontSee(route('portal.ip-whitelists.update', 1));
    $detail->assertDontSee(route('portal.ip-whitelists.destroy', 1));

    $this->post('/portal/ip-whitelists', ['cidr' => '10.0.0.0/24'])->assertForbidden();
    $this->patch('/portal/ip-whitelists/1', ['cidr' => '10.0.0.0/24'])->assertForbidden();
    $this->delete('/portal/ip-whitelists/1')->assertForbidden();

    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'))->toBeTrue();
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/ip-whitelists?search=Office&status=active');
});

test('owner and admin manage canonical ip whitelist entries', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/ip-whitelists/4')) {
            return Http::response(['data' => [
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => 'Office',
                'status' => 'active',
                'enforcement_active' => false,
            ]], 200);
        }

        if ($request->method() === 'POST') {
            return Http::response(['data' => ['id' => 4]], 201);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $this->get('/portal/ip-whitelists/create')->assertOk()->assertSee('Tambah Entri IP Whitelist');
    $this->post('/portal/ip-whitelists', [
        'cidr' => '10.0.0.7/24',
        'label' => 'Office',
        'organization_id' => 999,
    ])->assertRedirect('/portal/ip-whitelists/4');

    $detail = $this->get('/portal/ip-whitelists/4')->assertOk();
    $detail->assertSee('10.0.0.0/24');
    $detail->assertSee(route('portal.ip-whitelists.update', 4));
    $detail->assertSee(route('portal.ip-whitelists.destroy', 4));

    $this->patch('/portal/ip-whitelists/4', [
        'cidr' => '192.168.1.9/24',
        'label' => 'Kantor',
        'organization_id' => 999,
    ])->assertRedirect('/portal/ip-whitelists/4');
    $this->delete('/portal/ip-whitelists/4')->assertRedirect('/portal/ip-whitelists');

    $this->actingAsPortalUser('admin', 10);
    $this->get('/portal/ip-whitelists/create')->assertOk();
    $this->post('/portal/ip-whitelists', ['cidr' => '172.16.0.99/16', 'label' => 'Admin'])
        ->assertRedirect('/portal/ip-whitelists/4');

    $create = collect($recorded)->first(fn (ClientRequest $request): bool => $request->method() === 'POST');
    expect($create->url())->toBe('http://gateway.test/api/portal/ip-whitelists');
    expect(json_decode($create->body(), true))->toBe(['cidr' => '10.0.0.0/24', 'label' => 'Office']);

    $update = collect($recorded)->first(fn (ClientRequest $request): bool => $request->method() === 'PATCH');
    expect($update->url())->toBe('http://gateway.test/api/portal/ip-whitelists/4');
    expect(json_decode($update->body(), true))->toBe(['cidr' => '192.168.1.0/24', 'label' => 'Kantor']);

    $adminCreate = collect($recorded)->filter(fn (ClientRequest $request): bool => $request->method() === 'POST')->last();
    expect(json_decode($adminCreate->body(), true))->toBe(['cidr' => '172.16.0.0/16', 'label' => 'Admin']);

    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'http://gateway.test/api/portal/ip-whitelists/4'))->toBeTrue();
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'organization_id')
        && ! str_contains($request->body(), 'organization_id')))->toBeTrue();
});

test('ip whitelist rejects invalid cidr locally', function () {
    Http::fake();
    $this->actingAsPortalUser('owner', 10);

    $this->from('/portal/ip-whitelists/create')
        ->post('/portal/ip-whitelists', ['cidr' => '10.0.0.0/33', 'label' => 'Office'])
        ->assertSessionHasErrors('cidr');

    Http::assertNothingSent();
});

test('ip whitelist maps not found and gateway validation errors', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'GET') {
            return Http::response(['message' => 'Data tidak ditemukan.'], 404);
        }

        return Http::response([
            'message' => 'CIDR tidak valid.',
            'errors' => ['cidr' => ['CIDR tidak valid.']],
        ], 422);
    });
    $this->actingAsPortalUser('owner', 10);

    $this->get('/portal/ip-whitelists/4')
        ->assertStatus(404)
        ->assertSee('Data Tidak Ditemukan');

    $this->from('/portal/ip-whitelists/create')
        ->post('/portal/ip-whitelists', ['cidr' => '10.0.0.0/24', 'label' => 'Office'])
        ->assertRedirect('/portal/ip-whitelists/create')
        ->assertSessionHasErrors('cidr');
});
