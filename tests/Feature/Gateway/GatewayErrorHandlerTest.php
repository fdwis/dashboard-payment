<?php

use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Gateway\GatewayException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class);

beforeEach(function () {
    Route::middleware('web')->match(['GET', 'POST'], '/_test/gateway/{key}', function (Request $request, string $key) {
        $exception = match ($key) {
            '401' => new GatewayException('unauthenticated', 401, 'gw-401', [], null, 'Sesi Anda telah berakhir. Silakan masuk kembali.'),
            '403' => new GatewayException('forbidden', 403, 'gw-403', [], null, 'Anda tidak memiliki akses untuk melakukan tindakan ini.'),
            '404' => new GatewayException('not_found', 404, 'gw-404', [], null, 'Data tidak ditemukan.'),
            '409' => new GatewayException('conflict', 409, 'gw-409', [], null, 'Kode referal terkunci.'),
            '422' => new GatewayException('validation_failed', 422, 'gw-422', ['email' => ['Email sudah digunakan.']], null, 'Data yang dikirim tidak valid.'),
            '422-url-notify' => new GatewayException('validation_failed', 422, 'gw-422-url', ['url_notify' => ['URL tidak diizinkan oleh kebijakan.']], null, 'Data yang dikirim tidak valid.'),
            '422-unmapped' => new GatewayException('validation_failed', 422, 'gw-422-unmapped', ['kode_gateway' => ['Kode tidak dikenal.']], null, 'Data yang dikirim tidak valid.'),
            '429' => new GatewayException('rate_limited', 429, 'gw-429', [], 60, 'Terlalu banyak permintaan ke Payment Gateway. Silakan coba lagi beberapa saat lagi.'),
            '503' => new GatewayException('gateway_unavailable', 503, 'gw-503', [], null, 'Layanan Payment Gateway sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.'),
            '502' => new GatewayException('invalid_response', 502, 'gw-502', [], null, 'Respons Payment Gateway tidak dapat diproses.'),
            default => new GatewayException('gateway_error', 400, 'gw-400', [], null, 'Permintaan ke Payment Gateway gagal.'),
        };

        throw $exception;
    });
});

function fullErrorSession(): array
{
    return [
        'auth.mfa_pending' => null,
        'auth.full_login_at' => now()->toIso8601String(),
        'auth.last_activity_at' => now()->toIso8601String(),
    ];
}

test('gateway 401 logs out user and redirects to login with generic message', function () {
    $user = User::factory()->internalAdmin()->create();

    $response = $this->actingAs($user)
        ->withSession(fullErrorSession())
        ->get('/_test/gateway/401');

    $response->assertRedirect('/login');
    $response->assertSessionHas('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
    $this->assertGuest();

    $event = SecurityEvent::query()->where('event', 'auth.gateway.unauthenticated')->latest('id')->first();
    expect($event)->not->toBeNull();
    expect($event->user_id)->toBe($user->id);
    expect($event->metadata)->toBe([
        'reason' => 'gateway_unauthorized',
        'request_id' => 'gw-401',
    ]);
});

test('gateway 401 returns json for json requests and still clears session', function () {
    $user = User::factory()->internalAdmin()->create();

    $this->actingAs($user)
        ->withSession(fullErrorSession())
        ->getJson('/_test/gateway/401')
        ->assertStatus(401)
        ->assertJsonPath('message', 'Sesi Anda telah berakhir. Silakan masuk kembali.')
        ->assertJsonPath('request_id', 'gw-401');

    $this->assertGuest();
});

test('gateway 403 and 404 render safe error pages and json', function () {
    $this->get('/_test/gateway/403')
        ->assertStatus(403)
        ->assertSee('Akses Ditolak')
        ->assertSee('Anda tidak memiliki akses untuk melakukan tindakan ini.')
        ->assertSee('Referensi: gw-403')
        ->assertDontSee('PRIVATE KEY');

    $this->getJson('/_test/gateway/404')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Data tidak ditemukan.')
        ->assertJsonPath('request_id', 'gw-404');

    $this->get('/_test/gateway/404')
        ->assertStatus(404)
        ->assertSee('Data Tidak Ditemukan');
});

test('gateway 409 redirects back with flash conflict and returns json conflict', function () {
    $this->from('/account/security')
        ->post('/_test/gateway/409')
        ->assertRedirect('/account/security')
        ->assertSessionHas('error', 'Kode referal terkunci.');

    $this->postJson('/_test/gateway/409')
        ->assertStatus(409)
        ->assertJsonPath('message', 'Kode referal terkunci.')
        ->assertJsonPath('request_id', 'gw-409');
});

test('gateway 422 redirects back with field errors without flashing sensitive input', function () {
    $this->from('/account/security')
        ->post('/_test/gateway/422', [
            'email' => 'new@example.test',
            'password' => 'secret-value',
            'current_password' => 'current-secret',
        ])
        ->assertRedirect('/account/security')
        ->assertSessionHasErrors(['email' => 'Email sudah digunakan.']);

    expect(session()->getOldInput('email'))->toBe('new@example.test');
    expect(session()->getOldInput('password'))->toBeNull();
    expect(session()->getOldInput('current_password'))->toBeNull();

    $this->postJson('/_test/gateway/422', ['email' => 'new@example.test'])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Data yang dikirim tidak valid.')
        ->assertJsonPath('errors.email.0', 'Email sudah digunakan.')
        ->assertJsonPath('request_id', 'gw-422');
});

test('gateway 422 maps url_notify error to dashboard url field', function () {
    $this->from('/admin/referral-clients/109')
        ->post('/_test/gateway/422-url-notify', [
            'url' => 'http://payment-gateway.test/api/test',
        ])
        ->assertRedirect('/admin/referral-clients/109')
        ->assertSessionHasErrors(['url' => 'URL tidak diizinkan oleh kebijakan.']);

    expect(session()->getOldInput('url'))->toBe('http://payment-gateway.test/api/test');
});

test('gateway 422 exposes unmapped field errors as gateway alert fallback', function () {
    $this->from('/admin/referral-clients/109')
        ->post('/_test/gateway/422-unmapped', [
            'url' => 'http://payment-gateway.test/api/test',
        ])
        ->assertRedirect('/admin/referral-clients/109')
        ->assertSessionHasErrors(['gateway' => 'Kode tidak dikenal.']);
});

test('gateway 429 returns rate limit page and json with retry after header', function () {
    $this->get('/_test/gateway/429')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '60')
        ->assertSee('Terlalu Banyak Permintaan')
        ->assertSee('Referensi: gw-429');

    $this->getJson('/_test/gateway/429')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '60')
        ->assertJsonPath('message', 'Terlalu banyak permintaan ke Payment Gateway. Silakan coba lagi beberapa saat lagi.');
});

test('gateway 5xx shows safe page for get and safe flash for mutations', function () {
    $this->get('/_test/gateway/503')
        ->assertStatus(503)
        ->assertSee('Layanan Tidak Tersedia')
        ->assertSee('Layanan Payment Gateway sedang tidak dapat diakses.')
        ->assertSee('Referensi: gw-503');

    $this->from('/organizations')
        ->post('/_test/gateway/503')
        ->assertRedirect('/organizations')
        ->assertSessionHas('error', 'Layanan Payment Gateway tidak dapat diakses. Periksa status data sebelum mencoba lagi.');

    $this->postJson('/_test/gateway/503')
        ->assertStatus(503)
        ->assertJsonPath('message', 'Layanan Payment Gateway sedang tidak dapat diakses. Silakan coba lagi beberapa saat lagi.');

    $this->get('/_test/gateway/502')
        ->assertStatus(502)
        ->assertSee('Respons Payment Gateway tidak dapat diproses.');
});
