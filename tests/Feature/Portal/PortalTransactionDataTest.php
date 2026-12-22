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
                'bill_code' => 'REF-10',
                'customer_name' => '<b>Budi</b>',
                'cust_id' => 'CUST-1',
                'smt_id' => '20261',
                'va_no' => '8800123456',
                'due_date' => '2026-12-31 23:59:59',
                'payment_method' => 'VA',
                'channel' => 'BCA',
                'type' => 'payment',
                'bank_reference' => 'BANK-10',
                'direction' => 'out',
                'operation' => 'create',
                'endpoint' => 'https://bank.example.test',
                'status' => 'paid',
                'amount' => '150000',
                'total_amount' => '150000',
                'paid_at' => '2026-12-18 10:00:00',
                'secret' => 'should-not-display',
                'token' => 'token-secret',
                'created_at' => '2026-12-18 10:00:00',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 10, 'total' => 1],
        ], 200);
    });
    $this->actingAsPortalUser('owner', 10);

    $tagihans = $this->get('/portal/tagihans?bill_code=REF&status=paid&cust_id=CUST-1&per_page=10&sort=id&direction=desc&organization_id=999')
        ->assertOk();
    $tagihans->assertSee('Data Tagihan');
    $tagihans->assertSee('REF-10');
    $tagihans->assertSee('Rp 150.000');
    $tagihans->assertSee('&lt;b&gt;Budi&lt;/b&gt;', false);
    $tagihans->assertDontSee('<b>Budi</b>', false);
    $tagihans->assertDontSee('should-not-display');
    $tagihans->assertDontSee('token-secret');
    $tagihans->assertDontSee('Tidak tersedia');

    $this->get('/portal/pembayarans')->assertOk()->assertSee('Data Pembayaran');
    $transactions = $this->get('/portal/transactions')->assertOk();
    $transactions->assertSee('Data Transaksi');
    $transactions->assertSee('<select id="filter-type" name="type" class="form-select">', false);
    $transactions->assertSee('<select id="filter-status" name="status" class="form-select">', false);
    $transactions->assertSeeText('Inquiry');
    $transactions->assertSeeText('Payment');
    $transactions->assertSeeText('Reversal');
    $transactions->assertSeeText('Menunggu');
    $transactions->assertSeeText('Berhasil');
    $transactions->assertSeeText('Gagal');
    $transactions->assertDontSee('Detail Payload');
    $transactions->assertDontSee('/admin/transactions/');
    $this->get('/portal/logs')->assertOk()->assertSee('Log Bank');

    expect(collect($recorded)->map(fn (ClientRequest $request): string => $request->url())->all())->toBe([
        'http://gateway.test/api/portal/tagihans?bill_code=REF&cust_id=CUST-1&status=paid&per_page=10',
        'http://gateway.test/api/portal/pembayarans',
        'http://gateway.test/api/portal/transactions',
        'http://gateway.test/api/portal/logs',
    ]);
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && ! str_contains($request->url(), 'organization_id')))->toBeTrue();
});

test('portal tagihan uses compact filter and forwards mapped criterion', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 0],
        ], 200);
    });
    $this->actingAsPortalUser('member', 10);

    $response = $this->get('/portal/tagihans?filter_field=cust_id&filter_value=CUST-1&status=unpaid')->assertOk();
    $response->assertSee('<select id="filter-field" name="filter_field" class="form-select">', false);
    $response->assertSee('value="cust_id" selected', false);
    $response->assertSee('id="filter-value" name="filter_value"', false);
    $response->assertSee('value="CUST-1"', false);
    $response->assertSee('value="unpaid" selected', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/tagihans?cust_id=CUST-1&status=unpaid');
});

test('portal operational data compact filters map criteria and preserve legacy queries', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 0],
        ], 200);
    });
    $this->actingAsPortalUser('member', 10);

    $pembayaran = $this->get('/portal/pembayarans?filter_field=cust_id&filter_value=CUST-1')->assertOk();
    $pembayaran->assertSee('Filter Berdasarkan');
    $pembayaran->assertSee('value="cust_id" selected', false);
    $pembayaran->assertSee('value="CUST-1"', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/pembayarans?cust_id=CUST-1');

    $recorded = [];
    $transactions = $this->get('/portal/transactions?filter_field=bill_code&filter_value=REF-10&type=inquiry&status=pending')->assertOk();
    $transactions->assertSee('<input type="hidden" name="filter_field" value="bill_code">', false);
    $transactions->assertSee('value="REF-10"', false);
    $transactions->assertSee('value="inquiry" selected', false);
    $transactions->assertSee('value="pending" selected', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/transactions?bill_code=REF-10&type=inquiry&status=pending');

    $recorded = [];
    $logs = $this->get('/portal/logs?filter_field=bill_code&filter_value=REF-10&direction=response&operation=payment&per_page=25')->assertOk();
    $logs->assertSee('<input type="hidden" name="filter_field" value="bill_code">', false);
    $logs->assertSee('value="REF-10"', false);
    $logs->assertSee('<label for="filter-direction" class="form-label">Arah</label>', false);
    $logs->assertSee('value="response" selected', false);
    $logs->assertSee('<label for="filter-operation" class="form-label">Operasi</label>', false);
    $logs->assertSee('value="payment" selected', false);
    $logs->assertSee('<input type="hidden" name="per_page" value="25">', false);
    $logs->assertSee('<label for="per-page" class="small text-muted text-nowrap mb-0">Baris per halaman</label>', false);
    $logs->assertSee('<select id="per-page" name="per_page" class="form-select w-auto" data-per-page-select>', false);
    $logs->assertSee('<option value="25" selected>25 baris</option>', false);
    $logs->assertSeeText('Respons');
    $logs->assertSeeText('Pembayaran');
    expect(strpos($logs->getContent(), 'data-per-page-form'))->toBeLessThan(strpos($logs->getContent(), '<table'));
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/logs?bill_code=REF-10&direction=response&operation=payment&per_page=25');

    $recorded = [];
    $legacy = $this->get('/portal/logs?direction=request&operation=created-bill')->assertOk();
    $legacy->assertSee('value="request" selected', false);
    $legacy->assertSee('value="created-bill" selected', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/logs?direction=request&operation=created-bill');

    $recorded = [];
    $this->get('/portal/logs?filter_field=password&filter_value=secret')->assertOk();
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/logs');
});

test('portal operational data pages render per_page toolbar and forward page size', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 25, 'total' => 0],
        ], 200);
    });
    $this->actingAsPortalUser('member', 10);

    foreach (['tagihans', 'pembayarans', 'transactions', 'logs'] as $resource) {
        $response = $this->get('/portal/'.$resource.'?per_page=25')->assertOk();
        $response->assertSee('data-per-page-form', false);
        $response->assertSee('<option value="25" selected>25 baris</option>', false);
        expect(strpos($response->getContent(), 'data-per-page-form'))->toBeLessThan(strpos($response->getContent(), '<table'));
    }

    expect(array_map(fn (ClientRequest $request): string => $request->url(), $recorded))->toBe([
        'http://gateway.test/api/portal/tagihans?per_page=25',
        'http://gateway.test/api/portal/pembayarans?per_page=25',
        'http://gateway.test/api/portal/transactions?per_page=25',
        'http://gateway.test/api/portal/logs?per_page=25',
    ]);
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
