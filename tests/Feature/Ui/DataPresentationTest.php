<?php

use App\Support\UiValue;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('ui value formats currency dates and derived statuses consistently', function () {
    expect(UiValue::currency('150000'))->toBe('Rp 150.000');
    expect(UiValue::currency('150000.5'))->toBe('Rp 150.000,50');
    expect(UiValue::datetime('2026-12-18 10:00:00'))->toBe('18-12-2026 10:00');
    expect(UiValue::text(null))->toBe('Tidak tersedia');
    expect(UiValue::text(''))->toBe('Tidak tersedia');
    expect(UiValue::statusLabel('not_configured'))->toBe('Belum diatur');
    expect(UiValue::statusLabel('canceled'))->toBe('Dibatalkan');
    expect(UiValue::statusLabel('cancelled'))->toBe('Dibatalkan');
    expect(UiValue::statusLabel('partial'))->toBe('Dibayar sebagian');
    expect(UiValue::logDirectionLabel('request'))->toBe('Permintaan');
    expect(UiValue::logDirectionLabel('response'))->toBe('Respons');
    expect(UiValue::logDirectionVariant('response'))->toBe('success');
    expect(UiValue::logOperationLabel('created-bill'))->toBe('Buat Tagihan');
    expect(UiValue::logOperationLabel('payment'))->toBe('Pembayaran');
    expect(UiValue::endpointLabel('https://gateway.test/api/h2h'))->toBe('gateway.test/api/h2h');
    expect(UiValue::oauthStatus(['revoked' => true]))->toBe('revoked');
    expect(UiValue::oauthStatus(['revoked' => false]))->toBe('active');
    expect(UiValue::referralConfigStatus(['is_active' => false]))->toBe('archived');
    expect(UiValue::grantTypes(['grant_types' => ['client_credentials', 'authorization_code']]))->toBe('client_credentials, authorization_code');
    expect(UiValue::relationLabel(['nama' => 'Virtual Account'], 3))->toBe('Virtual Account');
    expect(UiValue::clientName('Client A', 'client-a'))->toBe('Client A');
    expect(UiValue::clientName(null, 'client-a'))->toBe('client-a');
    expect(UiValue::clientName('', ''))->toBe('Belum diatur');
    expect(UiValue::referralParentLabel(['client_name' => 'Client A', 'code_referal' => '123456']))->toBe('Client A — Kode: 123456');
    expect(UiValue::referralParentLabel(['client_id' => 'client-a']))->toBe('client-a');
    expect(UiValue::referralParentLabel([], '7'))->toBe('7');
    expect(UiValue::auditActorLabel(['actor_user_id' => 3]))->toBe('User #3');
    expect(UiValue::auditActorLabel(['actor' => ['name' => 'Admin Audit']]))->toBe('Admin Audit');
    expect(UiValue::auditOrganizationLabel(['organization_id' => 4]))->toBe('Organisasi #4');
    expect(UiValue::auditOrganizationLabel([]))->toBe('Global');
});

test('available relation fields render without placeholder dashes', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_ends_with($url, '/api/admin/organizations/5')) {
            return Http::response(['data' => [
                'id' => 5,
                'name' => 'Organisasi A',
                'code_referal' => '123456',
                'status' => 'active',
                'oauth_client_id' => 'client-uuid-5',
                'referal_client_id' => 9,
            ]], 200);
        }

        if (str_contains($url, '/api/admin/oauth-clients')) {
            return Http::response(['data' => [[
                'id' => 'client-uuid-5',
                'name' => 'Client A',
                'grant_types' => ['client_credentials'],
                'revoked' => false,
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        if (preg_match('#/api/admin/referral-clients/\d+$#', $url) === 1) {
            return Http::response(['data' => [
                'id' => 9,
                'client_id' => 'client-uuid-5',
                'code_referal' => '123456',
                'url_approval_status' => 'approved',
                'url_notify' => 'https://hook.example.test/parent',
                'notify_configs_count' => 2,
            ]], 200);
        }

        if (str_contains($url, '/api/admin/notify-logs')) {
            return Http::response(['data' => [[
                'id' => 1,
                'transaction_id' => 'REF-1',
                'event_id' => 'evt-1',
                'status' => 'failed',
                'attempts' => 2,
                'last_attempt_at' => '2026-12-18 10:00:00',
            ]], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]], 200);
        }

        return Http::response(['data' => []], 200);
    });

    $this->actingAsFullAdmin('super-admin');

    $this->get('/admin/organizations/5')
        ->assertOk()
        ->assertSee('client-uuid-5')
        ->assertSee('123456')
        ->assertDontSee('Tidak tersedia');

    $this->get('/admin/oauth-clients')
        ->assertOk()
        ->assertSee('client-uuid-5')
        ->assertSee('Aktif')
        ->assertSee('client_credentials');

    $this->get('/admin/referral-clients/9')
        ->assertOk()
        ->assertSee('https://hook.example.test/parent')
        ->assertSee('Disetujui')
        ->assertDontSee('Belum diatur');

    $this->get('/admin/notify-logs')
        ->assertOk()
        ->assertSee('REF-1')
        ->assertSee('evt-1')
        ->assertSee('Gagal');
});

test('status badges are localized and missing optional values use semantic fallbacks', function () {
    Http::fake(function (ClientRequest $request) {
        $url = $request->url();

        if (str_contains($url, '/api/admin/referral-clients/2/webhook-keys')) {
            return Http::response([
                'data' => [['key_id' => 'key-1', 'status' => 'pending', 'created_at' => null]],
                'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        if (str_ends_with($url, '/api/admin/ip-whitelists/4')) {
            return Http::response(['data' => [
                'id' => 4,
                'cidr' => '10.0.0.0/24',
                'label' => null,
                'status' => 'active',
            ]], 200);
        }

        if (str_ends_with($url, '/api/admin/organizations/5/users/2')) {
            return Http::response(['data' => [
                'id' => 2,
                'name' => null,
                'email' => null,
                'organization_role' => null,
                'status' => 'inactive',
            ]], 200);
        }

        if (str_contains($url, '/api/admin/organizations/5/users')) {
            return Http::response([
                'data' => [[
                    'id' => 2,
                    'name' => null,
                    'email' => null,
                    'organization_role' => 'member',
                    'status' => 'active',
                ]],
                'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
            ], 200);
        }

        return Http::response(['data' => []], 200);
    });
    $this->actingAsFullAdmin('super-admin');

    $keys = $this->get('/admin/referral-clients/2/webhook-keys')->assertOk();
    $keys->assertSeeText('Menunggu');
    $keys->assertSeeText('Belum diaktivasi');
    $keys->assertSeeText('Tidak tersedia');
    expect($keys->getContent())
        ->not->toContain('>pending<')
        ->not->toContain('>—<')
        ->not->toContain('>-<');

    $ip = $this->get('/admin/ip-whitelists/4')->assertOk();
    $ip->assertSeeText('Aktif');
    $ip->assertSeeText('Belum diisi');
    expect($ip->getContent())
        ->not->toContain('>active<')
        ->not->toContain('>—<')
        ->not->toContain('>-<');

    $users = $this->get('/admin/organizations/5/users')->assertOk();
    $users->assertSeeText('Aktif');
    $users->assertSeeText('Member');
    $users->assertSeeText('Tidak tersedia');
    expect($users->getContent())
        ->not->toContain('>active<')
        ->not->toContain('>—<')
        ->not->toContain('>-<');

    $user = $this->get('/admin/organizations/5/users/2')->assertOk();
    $user->assertSeeText('Nonaktif');
    $user->assertSeeText('Tidak tersedia');
    expect($user->getContent())
        ->not->toContain('>inactive<')
        ->not->toContain('>—<')
        ->not->toContain('>-<');
});
