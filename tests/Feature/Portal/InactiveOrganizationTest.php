<?php

use App\Models\SecurityEvent;
use Illuminate\Support\Facades\Http;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

test('gateway inactive organization 403 ends session and renders blocked page', function () {
    Http::fake(function () {
        return Http::response([
            'message' => 'Organisasi nonaktif.',
            'error_code' => 'organization_inactive',
            'request_id' => 'req-inactive',
        ], 403);
    });

    $user = $this->actingAsPortalUser('owner', 10, ['name' => 'Owner Tenant']);

    $response = $this->get('/portal/dashboard');

    $response->assertStatus(403);
    $response->assertSee('Organisasi Tidak Aktif');
    $response->assertSee('Akses organisasi telah dihentikan');
    $response->assertSee('Kembali ke Halaman Masuk');
    $response->assertDontSee('Owner Tenant');
    $response->assertDontSeeText('Aktivasi');
    $response->assertDontSeeText('Reactivate');
    $this->assertGuest();

    $event = SecurityEvent::query()->where('event', 'auth.portal.organization_inactive')->first();
    expect($event)->not->toBeNull();
    expect($event->user_id)->toBe($user->id);
    expect($event->metadata['reason'])->toBe('organization_inactive');
    expect($event->metadata['organization_role'])->toBe('owner');
});

test('gateway 423 with disabled code blocks portal access', function () {
    Http::fake(function () {
        return Http::response([
            'code' => 'organization_disabled',
            'request_id' => 'req-423',
        ], 423);
    });

    $this->actingAsPortalUser('admin', 10);

    $response = $this->get('/portal/organization');

    $response->assertStatus(403);
    $response->assertSee('Organisasi Tidak Aktif');
    $this->assertGuest();

    $event = SecurityEvent::query()->where('event', 'auth.portal.organization_inactive')->first();
    expect($event)->not->toBeNull();
    expect($event->metadata['reason'])->toBe('organization_disabled');
});

test('inactive profile status from gateway also blocks portal', function () {
    Http::fake(function () {
        return Http::response([
            'data' => [
                'id' => 10,
                'name' => 'Org Tenant',
                'status' => 'inactive',
            ],
        ], 200);
    });

    $this->actingAsPortalUser('member', 10);

    $response = $this->get('/portal/dashboard');

    $response->assertStatus(403);
    $response->assertSee('Organisasi Tidak Aktif');
    $response->assertDontSee('Org Tenant');
    $this->assertGuest();
    expect(SecurityEvent::query()->where('event', 'auth.portal.organization_inactive')->exists())->toBeTrue();
});

test('gateway 403 with safe inactive message blocks portal', function () {
    Http::fake(function () {
        return Http::response([
            'message' => 'Organization is disabled by administrator.',
        ], 403);
    });

    $this->actingAsPortalUser('owner', 10);

    $response = $this->get('/portal/dashboard');

    $response->assertStatus(403);
    $response->assertSee('Organisasi Tidak Aktif');
    $this->assertGuest();
});

test('inactive organization json request returns safe 403 without tenant data', function () {
    Http::fake(function () {
        return Http::response([
            'message' => 'Akses organisasi nonaktif.',
            'error_code' => 'organization_inactive',
            'request_id' => 'req-json',
        ], 403);
    });

    $this->actingAsPortalUser('owner', 10);

    $response = $this->getJson('/portal/dashboard');

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'Akses organisasi telah dihentikan. Hubungi administrator Payment Gateway.',
        'request_id' => 'req-json',
    ]);
    $response->assertJsonMissingPath('data');
    $this->assertGuest();
});

test('normal forbidden response and role denial do not log out user', function () {
    Http::fake(function () {
        return Http::response([
            'message' => 'Forbidden.',
            'error_code' => 'forbidden',
        ], 403);
    });

    $owner = $this->actingAsPortalUser('owner', 10);

    $this->get('/portal/dashboard')
        ->assertStatus(403)
        ->assertSee('Akses Ditolak');
    $this->assertAuthenticatedAs($owner);
    expect(SecurityEvent::query()->where('event', 'auth.portal.organization_inactive')->exists())->toBeFalse();

    $member = $this->actingAsPortalUser('member', 10);

    $this->post('/portal/ip-whitelists', ['cidr' => '10.0.0.0/24'])->assertForbidden();
    $this->assertAuthenticatedAs($member);
    expect(SecurityEvent::query()->where('event', 'auth.portal.organization_inactive')->exists())->toBeFalse();
});
