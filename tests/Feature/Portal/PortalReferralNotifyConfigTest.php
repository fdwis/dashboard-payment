<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

test('member can read referral notify configs but cannot mutate', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/payment-types')) {
            return Http::response(['data' => [
                ['id' => 3, 'name' => 'Virtual Account'],
                ['id' => 4, 'name' => 'QRIS'],
            ]], 200);
        }

        if (str_ends_with($request->url(), '/api/portal/referral-notify-configs/8')) {
            return Http::response(['data' => [
                'id' => 8,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                'display_name' => 'Config A',
                'is_active' => true,
                'url_notify' => 'https://child.example.test/hook',
                'effective_url' => 'https://child.example.test/hook',
                'effective_url_source' => 'child',
                'url_approval_status' => 'approved',
            ]], 200);
        }

        return Http::response([
            'data' => [[
                'id' => 8,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                'display_name' => 'Config A',
                'is_active' => true,
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });
    $this->actingAsPortalUser('member', 10);

    $index = $this->get('/portal/referral-notify-configs?jenis_pembayaran_id=3&is_active=1')->assertOk();
    $index->assertSee('Config A');
    $index->assertSee('Virtual Account');
    $index->assertSee('QRIS');
    $index->assertSee('value="3" selected', false);
    $index->assertDontSee('id="jenis_pembayaran_id" name="jenis_pembayaran_id" type="number"', false);
    $index->assertDontSee(route('portal.referral-notify-configs.create'));

    $detail = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $detail->assertSee('https://child.example.test/hook');
    $detail->assertSee('URL Efektif');
    $detail->assertDontSee(route('portal.referral-notify-configs.update', 8));
    $detail->assertDontSee(route('portal.referral-notify-configs.destroy', 8));
    $detail->assertDontSee(route('portal.referral-notify-configs.restore', 8));
    $detail->assertDontSee(route('portal.referral-notify-configs.notify-url.update', 8));
    $detail->assertDontSee(route('portal.referral-clients.notify-url.update', 1));
    $detail->assertDontSee(route('portal.referral-clients.webhook-keys.index', 1));

    $this->post('/portal/referral-notify-configs', [
        'referal_client_id' => 1,
        'jenis_pembayaran_id' => 3,
        'display_name' => 'Config B',
    ])->assertForbidden();
    $this->patch('/portal/referral-notify-configs/8', ['display_name' => 'Config B'])->assertForbidden();
    $this->delete('/portal/referral-notify-configs/8')->assertForbidden();
    $this->post('/portal/referral-notify-configs/8/restore')->assertForbidden();
    $this->put('/portal/referral-notify-configs/8/notify-url', ['url' => 'https://new.example.test/hook'])->assertForbidden();
    $this->delete('/portal/referral-notify-configs/8/notify-url')->assertForbidden();
    $this->put('/portal/referral-clients/1/notify-url', ['url' => 'https://new.example.test/hook'])->assertForbidden();
    $this->delete('/portal/referral-clients/1/notify-url')->assertForbidden();

    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'))->toBeTrue();
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/referral-notify-configs?jenis_pembayaran_id=3&is_active=1');
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && $request->url() === 'http://gateway.test/api/portal/payment-types'))->toBeTrue();
});

test('owner and admin manage referral notify configs urls and parent url', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/organization')) {
            return Http::response(['data' => [
                'id' => 10,
                'name' => 'Tenant Org',
                'status' => 'active',
                'oauth_client_id' => 'client-10',
                'referal_client_id' => 1,
            ]], 200);
        }

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/payment-types')) {
            return Http::response(['data' => [
                ['id' => 3, 'name' => 'Virtual Account'],
                ['id' => 4, 'name' => 'QRIS'],
            ]], 200);
        }

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/referral-notify-configs/8')) {
            return Http::response(['data' => [
                'id' => 8,
                'referal_client_id' => 1,
                'jenis_pembayaran_id' => 3,
                'jenis_pembayaran' => ['id' => 3, 'nama' => 'Virtual Account'],
                'display_name' => '<b>Config A</b>',
                'is_active' => true,
                'url_notify' => 'https://child.example.test/hook',
                'effective_url' => 'https://child.example.test/hook',
                'effective_url_source' => 'parent',
                'url_approval_status' => 'approved',
            ]], 200);
        }

        if ($request->method() === 'POST' && str_ends_with($request->url(), '/api/portal/referral-notify-configs')) {
            return Http::response(['data' => ['id' => 8]], 201);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $this->actingAsPortalUser('admin', 10);

    $this->get('/portal/referral-notify-configs/create')
        ->assertOk()
        ->assertSee('Tambah Referral Notify Config')
        ->assertSee('client-10')
        ->assertSee('Virtual Account')
        ->assertSee('QRIS')
        ->assertSee('id="referal_client_id_display"', false)
        ->assertDontSee('name="referal_client_id"', false);

    $this->post('/portal/referral-notify-configs', [
        'jenis_pembayaran_id' => 3,
        'display_name' => 'Config A',
        'organization_id' => 999,
    ])->assertRedirect('/portal/referral-notify-configs/8');

    $detail = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $detail->assertSee('&lt;b&gt;Config A&lt;/b&gt;', false);
    $detail->assertDontSee('<b>Config A</b>', false);
    $detail->assertSee('https://child.example.test/hook');
    $detail->assertSee('URL Induk (Fallback)');
    $detail->assertSee('fallback', false);
    $detail->assertSee(route('portal.referral-notify-configs.update', 8));
    $detail->assertSee(route('portal.referral-clients.notify-url.update', 1));
    $detail->assertDontSee('name="parentId"', false);
    $detail->assertSee(route('portal.referral-notify-configs.notify-url.update', 8));
    $detail->assertDontSee(route('portal.referral-clients.webhook-keys.index', 1));

    $this->patch('/portal/referral-notify-configs/8', ['display_name' => 'Config B', 'organization_id' => 999])
        ->assertRedirect('/portal/referral-notify-configs/8');
    $this->from('/portal/referral-notify-configs/8')
        ->put('/portal/referral-notify-configs/8/notify-url', ['url' => 'https://new.example.test/hook', 'organization_id' => 999])
        ->assertRedirect('/portal/referral-notify-configs/8');
    $this->from('/portal/referral-notify-configs/8')
        ->delete('/portal/referral-notify-configs/8/notify-url')
        ->assertRedirect('/portal/referral-notify-configs/8');
    $this->delete('/portal/referral-notify-configs/8')->assertRedirect('/portal/referral-notify-configs');
    $this->post('/portal/referral-notify-configs/8/restore')->assertRedirect('/portal/referral-notify-configs/8');

    $this->actingAsPortalUser('owner', 10);

    $ownerDetail = $this->get('/portal/referral-notify-configs/8')->assertOk();
    $ownerDetail->assertSee(route('portal.referral-clients.webhook-keys.index', 1));

    $this->from('/portal/referral-notify-configs/8')
        ->put('/portal/referral-clients/1/notify-url', ['url' => 'https://parent-new.example.test/hook'])
        ->assertRedirect('/portal/referral-notify-configs/8');
    $this->from('/portal/referral-notify-configs/8')
        ->delete('/portal/referral-clients/1/notify-url')
        ->assertRedirect('/portal/referral-notify-configs/8');

    $create = collect($recorded)->first(fn (ClientRequest $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/api/portal/referral-notify-configs'));
    expect($create->url())->toBe('http://gateway.test/api/portal/referral-notify-configs');
    expect(json_decode($create->body(), true))->toBe([
        'jenis_pembayaran_id' => 3,
        'display_name' => 'Config A',
    ]);
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && str_ends_with($request->url(), '/api/portal/payment-types')))->toBeTrue();

    $update = collect($recorded)->first(fn (ClientRequest $request): bool => $request->method() === 'PATCH');
    expect($update->url())->toBe('http://gateway.test/api/portal/referral-notify-configs/8');
    expect(json_decode($update->body(), true))->toBe(['display_name' => 'Config B']);

    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'PUT'
        && $request->url() === 'http://gateway.test/api/portal/referral-notify-configs/8/notify-url'
        && json_decode($request->body(), true) === ['url_notify' => 'https://new.example.test/hook']))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'http://gateway.test/api/portal/referral-notify-configs/8/notify-url'))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'http://gateway.test/api/portal/referral-notify-configs/8'))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://gateway.test/api/portal/referral-notify-configs/8/restore'))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'PUT'
        && $request->url() === 'http://gateway.test/api/portal/referral-clients/1/notify-url'
        && json_decode($request->body(), true) === ['url_notify' => 'https://parent-new.example.test/hook']))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
        && $request->url() === 'http://gateway.test/api/portal/referral-clients/1/notify-url'))->toBeTrue();

    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'organization_id')
        && ! str_contains($request->body(), 'organization_id')))->toBeTrue();
});

test('referral notify config validates input locally', function () {
    Http::fake();
    $this->actingAsPortalUser('admin', 10);

    $this->from('/portal/referral-notify-configs/create')->post('/portal/referral-notify-configs', [
        'jenis_pembayaran_id' => '',
        'display_name' => '',
    ])->assertSessionHasErrors(['jenis_pembayaran_id', 'display_name']);

    $this->from('/portal/referral-notify-configs/create')->post('/portal/referral-notify-configs', [
        'referal_client_id' => 999,
        'jenis_pembayaran_id' => 3,
        'display_name' => 'Config A',
    ])->assertSessionHasErrors('referal_client_id');

    $this->from('/portal/referral-notify-configs/create')->post('/portal/referral-notify-configs', [
        'jenis_pembayaran_id' => 3,
        'display_name' => str_repeat('a', 101),
    ])->assertSessionHasErrors(['display_name' => 'Nama tampilan maksimal 100 karakter.']);

    $this->from('/portal/referral-notify-configs/8')
        ->patch('/portal/referral-notify-configs/8', ['display_name' => str_repeat('a', 101)])
        ->assertSessionHasErrors(['display_name' => 'Nama tampilan maksimal 100 karakter.']);

    $this->from('/portal/referral-notify-configs/8')
        ->put('/portal/referral-notify-configs/8/notify-url', ['url' => 'bukan-url'])
        ->assertSessionHasErrors('url');

    $this->from('/portal/referral-notify-configs/8')
        ->put('/portal/referral-notify-configs/8/notify-url', [
            'url' => 'https://example.test/'.str_repeat('a', 256),
        ])
        ->assertSessionHasErrors(['url' => 'URL webhook maksimal 255 karakter.']);

    Http::assertNothingSent();
});

test('create form keeps selected payment type after validation error', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/organization')) {
            return Http::response(['data' => [
                'id' => 10,
                'name' => 'Tenant Org',
                'status' => 'active',
                'oauth_client_id' => 'client-10',
                'referal_client_id' => 1,
            ]], 200);
        }

        if ($request->method() === 'GET' && str_ends_with($request->url(), '/api/portal/payment-types')) {
            return Http::response(['data' => [
                ['id' => 3, 'name' => 'Virtual Account'],
                ['id' => 4, 'name' => 'QRIS'],
            ]], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsPortalUser('admin', 10);

    $this->from('/portal/referral-notify-configs/create')
        ->followingRedirects()
        ->post('/portal/referral-notify-configs', [
            'jenis_pembayaran_id' => 3,
            'display_name' => str_repeat('a', 101),
        ])
        ->assertOk()
        ->assertSee('Nama tampilan maksimal 100 karakter.')
        ->assertSee('value="3" selected', false);
});

test('referral notify config maps url policy 422 and archive conflict 409', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'PUT') {
            return Http::response([
                'message' => 'URL tidak valid.',
                'errors' => ['url_notify' => ['URL tidak diizinkan oleh kebijakan.']],
            ], 422);
        }

        return Http::response(['message' => 'Konflik arsip config.'], 409);
    });
    $this->actingAsPortalUser('admin', 10);

    $this->from('/portal/referral-notify-configs/8')
        ->put('/portal/referral-notify-configs/8/notify-url', ['url' => 'https://evil.example.test/hook'])
        ->assertRedirect('/portal/referral-notify-configs/8')
        ->assertSessionHasErrors(['url' => 'URL tidak diizinkan oleh kebijakan.']);

    $this->from('/portal/referral-notify-configs/8')
        ->delete('/portal/referral-notify-configs/8')
        ->assertRedirect('/portal/referral-notify-configs/8')
        ->assertSessionHas('error', 'Konflik arsip config.');
});
