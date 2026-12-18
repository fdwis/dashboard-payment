<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('internal users can read all transaction data resources with filters and redaction', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [[
                'id' => 10,
                'bill_code' => 'REF-10',
                'customer_name' => 'Budi',
                'va_no' => '8800123456',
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

    $this->get('/admin/tagihans?bill_code=REF&cust_id=CUST-1&status=paid')
        ->assertOk()
        ->assertSee('Data Tagihan')
        ->assertSee('REF-10')
        ->assertSee('Budi')
        ->assertSee('Rp 150.000')
        ->assertSee('Lunas')
        ->assertDontSee('should-not-display')
        ->assertDontSee('Tidak tersedia');

    $this->get('/admin/pembayarans')->assertOk()->assertSee('Data Pembayaran')->assertSee('Rp 150.000');
    $this->get('/admin/transactions')->assertOk()->assertSee('Data Transaksi')->assertSee('BANK-REF-10');
    $this->get('/admin/logs')->assertOk()->assertSee('Log Bank')->assertSee('create');

    expect($recorded[0]->url())->toContain('/api/admin/tagihans?');
    expect($recorded[0]->url())->toContain('bill_code=REF');
    expect($recorded[0]->url())->toContain('cust_id=CUST-1');
    expect($recorded[0]->url())->toContain('status=paid');
    expect($recorded[0]->url())->not->toContain('search=');
    expect($recorded[0]->url())->not->toContain('from=');
    expect(collect($recorded)->map(fn (ClientRequest $request) => $request->url())->all())->toBe([
        'http://gateway.test/api/admin/tagihans?bill_code=REF&cust_id=CUST-1&status=paid',
        'http://gateway.test/api/admin/pembayarans',
        'http://gateway.test/api/admin/transactions',
        'http://gateway.test/api/admin/logs',
    ]);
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
