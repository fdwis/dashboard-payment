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
                'kode_tagihan' => 'REF-10',
                'nama' => 'Budi',
                'reference' => 'REF-10',
                'status' => 'paid',
                'amount' => '150000',
                'secret' => 'should-not-display',
                'created_at' => '2026-12-18 10:00:00',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $this->get('/admin/tagihans?search=REF&status=paid&from=2026-01-01&to=2026-01-31')
        ->assertOk()
        ->assertSee('Data Tagihan')
        ->assertSee('REF-10')
        ->assertDontSee('should-not-display');

    $this->get('/admin/pembayarans')->assertOk()->assertSee('Data Pembayaran');
    $this->get('/admin/transactions')->assertOk()->assertSee('Data Transaksi');
    $this->get('/admin/logs')->assertOk()->assertSee('Log Bank');

    expect($recorded[0]->url())->toContain('/api/admin/tagihans?');
    expect($recorded[0]->url())->toContain('search=REF');
    expect($recorded[0]->url())->toContain('status=paid');
    expect($recorded[0]->url())->toContain('from=2026-01-01');
    expect($recorded[0]->url())->toContain('to=2026-01-31');
    expect(collect($recorded)->map(fn (ClientRequest $request) => $request->url())->all())->toBe([
        'http://gateway.test/api/admin/tagihans?search=REF&status=paid&from=2026-01-01&to=2026-01-31',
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
