<?php

use App\Models\User;
use App\Services\Gateway\GatewayException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

test('http error pages render safe messages without exposing exception details', function () {
    Route::middleware('web')->get('/_test/abort/{status}', function (Request $request, string $status) {
        abort((int) $status, 'Detail internal yang tidak boleh tampil.');
    });

    $expectations = [
        403 => 'Akses Ditolak',
        404 => 'Data Tidak Ditemukan',
        419 => 'Sesi Formulir Kedaluwarsa',
        500 => 'Terjadi Kesalahan',
        503 => 'Layanan Tidak Tersedia',
    ];

    foreach ($expectations as $status => $title) {
        $response = $this->get('/_test/abort/'.$status);

        $response->assertStatus($status);
        $response->assertSee($title);
        $response->assertSee('HTTP '.$status);
        $response->assertSee('role="alert"', false);
        $response->assertDontSee('Detail internal yang tidak boleh tampil.');
        $response->assertDontSee('stack trace');
    }
});

test('gateway validation error without a mapped field shows accessible global summary', function () {
    Route::middleware('web')->post('/_test/gateway-global-validation', function () {
        throw new GatewayException(
            errorKey: 'validation_failed',
            statusCode: 422,
            requestId: 'gw-global',
            fieldErrors: [],
            message: 'Data Gateway tidak valid.',
        );
    });

    $user = User::factory()->internalAdmin()->create();

    $response = $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->from('/account/security')
        ->followingRedirects()
        ->post('/_test/gateway-global-validation');

    $response->assertOk();
    $response->assertSee('Periksa kembali isian formulir.');
    $response->assertSee('Data Gateway tidak valid.');
    $response->assertSee('role="alert"', false);
});
