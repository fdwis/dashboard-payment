<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('oauth client routes require super admin', function () {
    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/oauth-clients')->assertForbidden();
    $this->post('/admin/oauth-clients', ['name' => 'Client'])->assertForbidden();
    $this->get('/admin/oauth-clients/1')->assertForbidden();
    $this->patch('/admin/oauth-clients/1', ['name' => 'Client'])->assertForbidden();
    $this->delete('/admin/oauth-clients/1')->assertForbidden();
    $this->post('/admin/oauth-clients/1/regenerate-secret')->assertForbidden();

    Http::assertNothingSent();
});

test('oauth client create shows secret once and revoked client hides actions', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'POST' && str_ends_with($request->url(), '/api/admin/oauth-clients')) {
            return Http::response(['data' => ['id' => 7, 'client_secret' => 'oauth-secret-once']], 201);
        }

        if (str_ends_with($request->url(), '/api/admin/oauth-clients/7') && $request->method() === 'GET') {
            $status = str_contains((string) collect($recorded)->pluck('url')->implode(' '), 'revoked-check') ? 'revoked' : 'active';

            return Http::response(['data' => ['id' => 7, 'client_id' => 'client-7', 'name' => 'Client A', 'status' => 'active']], 200);
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/oauth-clients?search=Client')->assertOk();
    $this->get('/admin/oauth-clients/create')->assertOk()->assertSee('Tambah OAuth Client');

    $this->post('/admin/oauth-clients', ['name' => 'Client A'])->assertRedirect('/admin/oauth-clients/7');

    $this->get('/admin/oauth-clients/7')->assertOk()->assertSee('oauth-secret-once');
    $this->get('/admin/oauth-clients/7')->assertOk()->assertDontSee('oauth-secret-once')->assertSee('Regenerasi Secret', false);

    $this->patch('/admin/oauth-clients/7', ['name' => 'Client B'])->assertRedirect('/admin/oauth-clients/7');
    $this->post('/admin/oauth-clients/7/regenerate-secret')->assertRedirect('/admin/oauth-clients/7');
    $this->delete('/admin/oauth-clients/7')->assertRedirect('/admin/oauth-clients');

    $create = collect($recorded)->first(fn (ClientRequest $request) => $request->method() === 'POST' && str_ends_with($request->url(), '/api/admin/oauth-clients'));
    expect($create->url())->toBe('http://gateway.test/api/admin/oauth-clients');
    expect(json_decode($create->body(), true))->toBe(['name' => 'Client A']);
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->url() === 'http://gateway.test/api/admin/oauth-clients/7/regenerate-secret'))->toBeTrue();
});

test('oauth client list forwards per_page and renders table toolbar', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [['id' => 7, 'client_id' => 'client-7', 'name' => 'Client A', 'status' => 'active']],
            'meta' => ['current_page' => 1, 'per_page' => 25, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $response = $this->get('/admin/oauth-clients?revoked=0&per_page=25')->assertOk();
    $response->assertSee('data-per-page-form', false);
    $response->assertSee('<option value="25" selected>25 baris</option>', false);
    expect(strpos($response->getContent(), 'data-per-page-form'))->toBeLessThan(strpos($response->getContent(), '<table'));
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/oauth-clients?revoked=0&per_page=25');
});

test('oauth client revoked state hides edit regenerate and revoke actions', function () {
    Http::fake(function () {
        return Http::response(['data' => ['id' => 7, 'client_id' => 'client-7', 'name' => 'Client A', 'status' => 'revoked']], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $response = $this->get('/admin/oauth-clients/7')->assertOk();
    $response->assertSee('tidak dapat diedit, diregenerasi, atau di-revoke ulang', false);
    $response->assertDontSee(route('admin.oauth-clients.regenerate-secret', 7));
    $response->assertDontSee(route('admin.oauth-clients.destroy', 7));
});
