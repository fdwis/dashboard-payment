<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class, AdminTestHelpers::class);

test('portal transaction data resources forward filters and redact sensitive fields', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [[
                'id' => 10,
                'kode_tagihan' => 'REF-10',
                'nama' => '<b>Budi</b>',
                'reference' => 'REF-10',
                'bank' => 'BCA',
                'endpoint' => 'https://bank.example.test',
                'status' => 'paid',
                'amount' => '150000',
                'total_amount' => '150000',
                'secret' => 'should-not-display',
                'token' => 'token-secret',
                'created_at' => '2026-12-18 10:00:00',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 10, 'total' => 1],
        ], 200);
    });
    $this->actingAsPortalUser('owner', 10);

    $tagihans = $this->get('/portal/tagihans?search=REF&status=paid&from=2026-01-01&to=2026-01-31&per_page=10&sort=id&direction=desc&organization_id=999')
        ->assertOk();
    $tagihans->assertSee('Data Tagihan');
    $tagihans->assertSee('REF-10');
    $tagihans->assertSee('&lt;b&gt;Budi&lt;/b&gt;', false);
    $tagihans->assertDontSee('<b>Budi</b>', false);
    $tagihans->assertDontSee('should-not-display');
    $tagihans->assertDontSee('token-secret');

    $this->get('/portal/pembayarans')->assertOk()->assertSee('Data Pembayaran');
    $this->get('/portal/transactions')->assertOk()->assertSee('Data Transaksi');
    $this->get('/portal/logs')->assertOk()->assertSee('Log Bank');

    expect(collect($recorded)->map(fn (ClientRequest $request): string => $request->url())->all())->toBe([
        'http://gateway.test/api/portal/tagihans?search=REF&status=paid&from=2026-01-01&to=2026-01-31&per_page=10&sort=id&direction=desc',
        'http://gateway.test/api/portal/pembayarans',
        'http://gateway.test/api/portal/transactions',
        'http://gateway.test/api/portal/logs',
    ]);
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && ! str_contains($request->url(), 'organization_id')))->toBeTrue();
});

test('all external roles can read empty transaction data while internal users are rejected', function () {
    Http::fake(function () {
        return Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 0],
        ], 200);
    });

    foreach (['owner', 'admin', 'member'] as $role) {
        $this->actingAsPortalUser($role, 10);

        foreach (['tagihans', 'pembayarans', 'transactions', 'logs'] as $resource) {
            $response = $this->get('/portal/'.$resource)->assertOk();
            $response->assertSee('Belum ada data');
        }
    }

    $this->actingAsFullAdmin('staff');
    foreach (['tagihans', 'pembayarans', 'transactions', 'logs'] as $resource) {
        $this->get('/portal/'.$resource)->assertForbidden();
    }
});

test('portal transaction data returns generic not found for cross tenant access', function () {
    Http::fake(function () {
        return Http::response(['message' => 'Data tenant lain tidak ditemukan.'], 404);
    });
    $this->actingAsPortalUser('member', 10);

    foreach (['tagihans', 'pembayarans', 'transactions', 'logs'] as $resource) {
        $response = $this->get('/portal/'.$resource)->assertStatus(404);
        $response->assertSee('Data Tidak Ditemukan');
        $response->assertDontSee('Data tenant lain');
    }
});
