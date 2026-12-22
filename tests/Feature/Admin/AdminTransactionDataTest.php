<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

test('internal users can read all transaction data resources with filters and redaction', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [[
                'id' => 10,
                'bill_code' => 'REF-10',
                'customer_name' => 'Budi',
                'cust_id' => 'CUST-1',
                'smt_id' => '20261',
                'va_no' => '8800123456',
                'due_date' => '2026-12-31 23:59:59',
                'payment_method' => 'VA',
                'channel' => 'BCA',
                'type' => 'payment',
                'bank_reference' => 'BANK-REF-10',
                'direction' => 'out',
                'operation' => 'create',
                'endpoint' => 'https://gateway.test/api/tagihan/create',
                'status' => 'paid',
                'amount' => '150000',
                'total_amount' => '150000',
                'paid_at' => '2026-12-18 10:00:00',
                'secret' => 'should-not-display',
                'created_at' => '2026-12-18 10:00:00',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/tagihans?bill_code=REF&va_no=8800123456&cust_id=CUST-1&smt_id=20261&status=paid')
        ->assertOk()
        ->assertSee('Data Tagihan')
        ->assertSee('REF-10')
        ->assertSee('Budi')
        ->assertSee('CUST-1')
        ->assertSee('20261')
        ->assertSee('31-12-2026 23:59')
        ->assertSee('ID Pelanggan')
        ->assertSee('SMT ID')
        ->assertSee('Tgl Kedaluwarsa')
        ->assertSee('Rp 150.000')
        ->assertSee('Lunas')
        ->assertDontSee('should-not-display')
        ->assertDontSee('Tidak tersedia');

    $this->get('/admin/pembayarans?cust_id=CUST-1&smt_id=20261&va_no=8800123456')
        ->assertOk()
        ->assertSee('Data Pembayaran')
        ->assertSee('Nama Pelanggan')
        ->assertSee('VA Pelanggan')
        ->assertSee('ID Pelanggan')
        ->assertSee('CUST-1')
        ->assertSee('8800123456')
        ->assertSee('Rp 150.000');

    $transactions = $this->get('/admin/transactions')->assertOk();
    $transactions->assertSee('Data Transaksi');
    $transactions->assertSee('BANK-REF-10');
    $transactions->assertSee('Detail Payload');
    $transactions->assertSee(route('admin.transactions.show', 10), false);
    $transactions->assertSee('<select id="filter-type" name="type" class="form-select">', false);
    $transactions->assertSee('<select id="filter-status" name="status" class="form-select">', false);
    $transactions->assertSeeText('Inquiry');
    $transactions->assertSeeText('Payment');
    $transactions->assertSeeText('Reversal');
    $transactions->assertSeeText('Menunggu');
    $transactions->assertSeeText('Berhasil');
    $transactions->assertSeeText('Gagal');

    $this->get('/admin/logs')->assertOk()->assertSee('Log Bank')->assertSee('create');

    expect($recorded[0]->url())->toContain('/api/admin/tagihans?');
    expect($recorded[0]->url())->toContain('bill_code=REF');
    expect($recorded[0]->url())->toContain('va_no=8800123456');
    expect($recorded[0]->url())->toContain('cust_id=CUST-1');
    expect($recorded[0]->url())->toContain('smt_id=20261');
    expect($recorded[0]->url())->toContain('status=paid');
    expect($recorded[0]->url())->not->toContain('search=');
    expect($recorded[0]->url())->not->toContain('from=');
    expect(collect($recorded)->map(fn (ClientRequest $request) => $request->url())->all())->toBe([
        'http://gateway.test/api/admin/tagihans?bill_code=REF&va_no=8800123456&cust_id=CUST-1&smt_id=20261&status=paid',
        'http://gateway.test/api/admin/pembayarans?cust_id=CUST-1&smt_id=20261&va_no=8800123456',
        'http://gateway.test/api/admin/transactions',
        'http://gateway.test/api/admin/logs',
    ]);
});

test('admin tagihan compact filter maps criteria and preserves selected state', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [[
                'id' => 10,
                'bill_code' => 'REF-10',
                'customer_name' => 'Budi',
                'cust_id' => 'CUST-1',
                'smt_id' => '20261',
                'va_no' => '8800123456',
                'status' => 'paid',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $response = $this->get('/admin/tagihans?filter_field=va_no&filter_value=8800123456&status=paid')->assertOk();
    $response->assertSee('Filter Berdasarkan');
    $response->assertSee('Nilai Filter');
    $response->assertSee('<select id="filter-field" name="filter_field" class="form-select">', false);
    $response->assertSee('value="va_no" selected', false);
    $response->assertSee('id="filter-value" name="filter_value"', false);
    $response->assertSee('value="8800123456"', false);
    $response->assertSee('<select id="filter-status" name="status" class="form-select">', false);
    $response->assertSee('value="paid" selected', false);
    $response->assertSeeText('Dibayar sebagian');
    $response->assertSeeText('Dibatalkan');
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/tagihans?va_no=8800123456&status=paid');

    $recorded = [];
    $legacy = $this->get('/admin/tagihans?bill_code=REF-10')->assertOk();
    $legacy->assertSee('value="bill_code" selected', false);
    $legacy->assertSee('value="REF-10"', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/tagihans?bill_code=REF-10');

    $recorded = [];
    $this->get('/admin/tagihans?filter_field=password&filter_value=secret&status=canceled')->assertOk();
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/tagihans?status=canceled');
});

test('admin operational data compact filters map criteria and preserve legacy queries', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 0],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $pembayaran = $this->get('/admin/pembayarans?filter_field=va_no&filter_value=8800123456')->assertOk();
    $pembayaran->assertSee('Filter Berdasarkan');
    $pembayaran->assertSeeText('VA Pelanggan');
    $pembayaran->assertSee('value="va_no" selected', false);
    $pembayaran->assertSee('value="8800123456"', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/pembayarans?va_no=8800123456');

    $recorded = [];
    $legacyPembayaran = $this->get('/admin/pembayarans?bill_code=REF-10&channel=BCA')->assertOk();
    $legacyPembayaran->assertSee('value="bill_code" selected', false);
    $legacyPembayaran->assertSee('value="REF-10"', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/pembayarans?bill_code=REF-10&channel=BCA');

    $recorded = [];
    $transactions = $this->get('/admin/transactions?filter_field=bill_code&filter_value=REF-10&type=payment&status=success')->assertOk();
    $transactions->assertSee('<input type="hidden" name="filter_field" value="bill_code">', false);
    $transactions->assertSee('value="REF-10"', false);
    $transactions->assertSeeText('Tipe');
    $transactions->assertSee('<select id="filter-type" name="type" class="form-select">', false);
    $transactions->assertSee('value="payment" selected', false);
    $transactions->assertSee('<select id="filter-status" name="status" class="form-select">', false);
    $transactions->assertSee('value="success" selected', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/transactions?bill_code=REF-10&type=payment&status=success');

    $recorded = [];
    $logs = $this->get('/admin/logs?filter_field=operation&filter_value=create')->assertOk();
    $logs->assertSee('value="operation" selected', false);
    $logs->assertSee('value="create"', false);
    $logs->assertDontSee('id="filter-status"', false);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/logs?operation=create');

    $recorded = [];
    $this->get('/admin/logs?filter_field=password&filter_value=secret&direction=out')->assertOk();
    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/logs?direction=out');
});

test('admin tagihan shows localized statuses with matching badge colors', function () {
    Http::fake(function () {
        return Http::response([
            'data' => [
                ['id' => 1, 'bill_code' => 'BILL-PAID', 'status' => 'paid'],
                ['id' => 2, 'bill_code' => 'BILL-UNPAID', 'status' => 'unpaid'],
                ['id' => 3, 'bill_code' => 'BILL-PARTIAL', 'status' => 'partial'],
                ['id' => 4, 'bill_code' => 'BILL-CANCELED', 'status' => 'canceled'],
            ],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 4],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $response = $this->get('/admin/tagihans')->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('bg-success')
        ->toContain('bg-warning')
        ->toContain('bg-info')
        ->toContain('bg-danger');
    $response->assertSeeText('Dibayar sebagian');
    $response->assertSeeText('Dibatalkan');
    $response->assertDontSeeText('Canceled');
    $response->assertDontSeeText('Partial');
});

test('admin transaction detail shows escaped payloads with sensitive data redacted', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_ends_with($url, '/api/admin/transactions/10')) {
            return Http::response(['data' => [
                'id' => 10,
                'bill_code' => 'REF-10',
                'client_id' => 'client-abc',
                'amount' => '150000',
                'type' => 'payment',
                'status' => 'success',
                'bank_reference' => 'BANK-10',
                'request_payload' => [
                    'nim' => '123',
                    'password' => 'secret-request',
                    'nested' => ['token' => 'token-secret'],
                    'visible' => 'aman',
                ],
                'response_payload' => [
                    'errorCode' => '00',
                    'note' => '<b>ok</b>',
                ],
                'created_at' => '2026-12-18 10:00:00',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/transactions/11')) {
            return Http::response(['data' => [
                'id' => 11,
                'bill_code' => 'REF-11',
                'client_id' => 'client-abc',
                'amount' => '150000',
                'type' => 'inquiry',
                'status' => 'pending',
                'request_payload' => null,
                'response_payload' => '',
                'created_at' => '2026-12-18 10:00:00',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/transactions/12')) {
            return Http::response(['data' => [
                'id' => 12,
                'bill_code' => 'REF-12',
                'type' => 'reversal',
                'status' => 'failed',
                'request_payload' => '<script>alert(1)</script>',
                'response_payload' => null,
                'created_at' => '2026-12-18 10:00:00',
            ]], 200);
        }

        return Http::response(['message' => 'Data tidak ditemukan.'], 404);
    });
    $this->actingAsFullAdmin('staff');

    $detail = $this->get('/admin/transactions/10')->assertOk();
    $detail->assertSeeText('Detail Transaksi');
    $detail->assertSeeText('Kode Tagihan: REF-10');
    $detail->assertSeeText('Request Payload');
    $detail->assertSeeText('Response Payload');
    $detail->assertSeeText('Informasi Teknis');
    $detail->assertSeeText('aman');
    $detail->assertSee('&quot;nim&quot;: &quot;123&quot;', false);
    $detail->assertSee('&lt;b&gt;ok&lt;/b&gt;', false);
    $detail->assertDontSee('<b>ok</b>', false);
    $detail->assertDontSee('secret-request');
    $detail->assertDontSee('token-secret');

    $empty = $this->get('/admin/transactions/11')->assertOk();
    $empty->assertSeeText('Request Payload');
    $empty->assertSeeText('Response Payload');
    $empty->assertSeeText('Tidak ada data');

    $raw = $this->get('/admin/transactions/12')->assertOk();
    $raw->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    $raw->assertDontSee('<script>alert(1)</script>', false);

    $this->get('/admin/transactions/999')->assertStatus(404)->assertSee('Data Tidak Ditemukan');
});

test('portal transaction detail route is not available to external users', function () {
    Http::fake();
    $this->actingAsPortalUser('owner', 10);

    $this->get('/admin/transactions/10')->assertForbidden();

    Http::assertNothingSent();
});

test('transaction data pages reject external users', function () {
    Http::fake();
    $owner = User::factory()->externalOwner(2)->create();
    $this->actingAs($owner)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/admin/transactions')
        ->assertForbidden();

    Http::assertNothingSent();
});
