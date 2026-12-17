<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('webhook key routes require super admin', function () {
    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/referral-clients/1/webhook-keys')->assertForbidden();
    $this->post('/admin/referral-clients/1/webhook-keys')->assertForbidden();
    $this->post('/admin/webhook-keys/key-1/activate')->assertForbidden();
    $this->post('/admin/webhook-keys/key-1/revoke')->assertForbidden();

    Http::assertNothingSent();
});

test('super admin can issue activate revoke keys and secret is shown once', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET') {
            return Http::response([
                'data' => [
                    ['key_id' => 'key-1', 'status' => 'pending', 'created_at' => '2026-12-18'],
                    ['key_id' => 'key-2', 'status' => 'revoked', 'created_at' => '2026-12-17'],
                ],
                'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 2],
            ], 200);
        }

        return Http::response(['data' => ['key_id' => 'key-1', 'signing_secret' => 'signing-secret-once']], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $this->post('/admin/referral-clients/1/webhook-keys')->assertRedirect('/admin/referral-clients/1/webhook-keys');

    $this->get('/admin/referral-clients/1/webhook-keys')
        ->assertOk()
        ->assertSee('signing-secret-once')
        ->assertSee('key-1')
        ->assertSee('Tidak ada aksi');

    $this->get('/admin/referral-clients/1/webhook-keys')
        ->assertOk()
        ->assertDontSee('signing-secret-once');

    $this->from('/admin/referral-clients/1/webhook-keys')->post('/admin/webhook-keys/key-1/activate')->assertRedirect('/admin/referral-clients/1/webhook-keys');
    $this->from('/admin/referral-clients/1/webhook-keys')->post('/admin/webhook-keys/key-1/revoke')->assertRedirect('/admin/referral-clients/1/webhook-keys');

    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/referral-clients/1/webhook-keys');
    expect($recorded[0]->method())->toBe('POST');
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->url() === 'http://gateway.test/api/admin/webhook-keys/key-1/activate'))->toBeTrue();
    expect(collect($recorded)->contains(fn (ClientRequest $request) => $request->url() === 'http://gateway.test/api/admin/webhook-keys/key-1/revoke'))->toBeTrue();
});
