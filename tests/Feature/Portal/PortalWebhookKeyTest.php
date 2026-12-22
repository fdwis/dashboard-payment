<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

test('webhook signing key portal routes are owner only', function () {
    Http::fake();

    $this->actingAsPortalUser('admin', 10);
    $this->get('/portal/referral-clients/5/webhook-keys')->assertForbidden();
    $this->post('/portal/referral-clients/5/webhook-keys')->assertForbidden();
    $this->post('/portal/webhook-keys/key-1/activate')->assertForbidden();
    $this->post('/portal/webhook-keys/key-1/revoke')->assertForbidden();

    $this->actingAsPortalUser('member', 10);
    $this->get('/portal/referral-clients/5/webhook-keys')->assertForbidden();
    $this->post('/portal/referral-clients/5/webhook-keys')->assertForbidden();

    Http::assertNothingSent();
});

test('owner issues activates revokes keys and secret is shown once', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET') {
            return Http::response([
                'data' => [
                    ['key_id' => 'key-1', 'status' => 'pending', 'created_at' => '2026-12-18'],
                    ['key_id' => '<b>key</b>', 'status' => 'revoked', 'created_at' => '2026-12-17'],
                ],
                'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 2],
            ], 200);
        }

        if ($request->url() === 'http://gateway.test/api/portal/referral-clients/5/webhook-keys') {
            return Http::response([
                'data' => ['key_id' => 'key-1', 'status' => 'pending'],
                'server_key' => 'portal-server-key-once',
            ], 201);
        }

        if (str_ends_with($request->url(), '/activate')) {
            return Http::response(['data' => ['key_id' => 'key-1', 'status' => 'active']], 200);
        }

        return Http::response(['data' => ['key_id' => 'key-1', 'status' => 'revoked']], 200);
    });
    $this->actingAsPortalUser('owner', 10);

    $this->post('/portal/referral-clients/5/webhook-keys')
        ->assertRedirect('/portal/referral-clients/5/webhook-keys');

    $index = $this->get('/portal/referral-clients/5/webhook-keys')->assertOk();
    $index->assertSee('portal-server-key-once');
    $index->assertSee('key-1');
    $index->assertSee('&lt;b&gt;key&lt;/b&gt;', false);
    $index->assertDontSee('<b>key</b>', false);
    $index->assertSee('Tidak ada aksi');
    $index->assertSeeText('Menunggu');
    $index->assertSeeText('Dicabut');
    $index->assertSeeText('Belum diaktivasi');
    expect($index->getContent())
        ->not->toContain('>pending<')
        ->not->toContain('>revoked<')
        ->not->toContain('>-<');
    $index->assertSee('data-confirm-title="Terbitkan signing key?"', false);
    $index->assertSee('Untuk rotasi');
    $index->assertDontSee(route('portal.webhook-keys.revoke', 'key-2'));

    $this->get('/portal/referral-clients/5/webhook-keys')
        ->assertOk()
        ->assertDontSee('portal-server-key-once');

    $this->from('/portal/referral-clients/5/webhook-keys')
        ->followingRedirects()
        ->post('/portal/webhook-keys/key-1/activate')
        ->assertOk()
        ->assertSee('Signing key berhasil diaktifkan/dirotasi.')
        ->assertDontSee('Signing Key Secret')
        ->assertDontSee('portal-server-key-once')
        ->assertDontSee('secret baru hanya ditampilkan sekali');

    $this->from('/portal/referral-clients/5/webhook-keys')
        ->post('/portal/webhook-keys/key-1/revoke')
        ->assertRedirect('/portal/referral-clients/5/webhook-keys');

    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://gateway.test/api/portal/referral-clients/5/webhook-keys'
        && $request->body() === ''))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://gateway.test/api/portal/webhook-keys/key-1/activate'))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request): bool => $request->method() === 'POST'
        && $request->url() === 'http://gateway.test/api/portal/webhook-keys/key-1/revoke'))->toBeTrue();
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'organization_id')
        && ! str_contains($request->body(), 'organization_id')))->toBeTrue();
});

test('webhook signing key maps not found and conflict errors', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'GET') {
            return Http::response(['message' => 'Data tidak ditemukan.'], 404);
        }

        return Http::response(['message' => 'Key masih aktif.'], 409);
    });
    $this->actingAsPortalUser('owner', 10);

    $this->get('/portal/referral-clients/5/webhook-keys')
        ->assertStatus(404)
        ->assertSee('Data Tidak Ditemukan');

    $this->from('/portal/referral-clients/5/webhook-keys')
        ->post('/portal/referral-clients/5/webhook-keys')
        ->assertRedirect('/portal/referral-clients/5/webhook-keys')
        ->assertSessionHas('error', 'Key masih aktif.');
});
