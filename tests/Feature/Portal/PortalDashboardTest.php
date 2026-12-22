<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class, AdminTestHelpers::class);

test('portal requires full external login', function () {
    $this->get('/portal/dashboard')->assertRedirect('/login');

    $user = User::factory()->externalOwner(10)->create();
    $this->actingAs($user)
        ->withSession([
            'auth.mfa_pending' => true,
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/portal/dashboard')
        ->assertRedirect('/mfa');

    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/portal/dashboard')->assertForbidden();
    $this->get('/portal/organization')->assertForbidden();

    Http::assertNothingSent();
});

test('external roles can open portal dashboard and organization profile', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response([
            'data' => [
                'id' => 10,
                'name' => '<b>Org</b>',
                'code_referal' => '123456',
                'status' => 'active',
                'contact_email' => 'org@example.test',
            ],
        ], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $ownerDashboard = $this->get('/portal/dashboard?organization_id=999')->assertOk();
    $ownerDashboard->assertSee('Ringkasan Portal');
    $ownerDashboard->assertSee('&lt;b&gt;Org&lt;/b&gt;', false);
    $ownerDashboard->assertDontSee('<b>Org</b>', false);
    $ownerDashboard->assertSee('123456');
    $ownerDashboard->assertSeeText('Aktif');
    $ownerDashboard->assertDontSee('>active<', false);
    $ownerDashboard->assertSee(route('portal.oauth-client.show'));
    $ownerDashboard->assertSee(route('portal.referral-notify-configs.index'));
    $ownerDashboard->assertSee(route('portal.ip-whitelists.index'));
    $ownerDashboard->assertSee(route('portal.notify-logs.index'));
    $ownerDashboard->assertSee(route('portal.tagihans.index'));
    $ownerDashboard->assertSee(route('portal.audit-logs.index'));
    $ownerDashboard->assertSeeText('Signing Key');
    $ownerDashboard->assertSee(route('account.security'));

    $ownerProfile = $this->get('/portal/organization?organization_id=999')->assertOk();
    $ownerProfile->assertSee('Profil Organisasi');
    $ownerProfile->assertSee('&lt;b&gt;Org&lt;/b&gt;', false);
    $ownerProfile->assertSee('org@example.test');
    $ownerProfile->assertSee('123456');

    expect($recorded[0]->method())->toBe('GET');
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/organization');
    expect($recorded[0]->body())->toBe('');
    expect($recorded[1]->url())->toBe('http://gateway.test/api/portal/organization');
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'organization_id') && ! str_contains($request->body(), 'organization_id')))->toBeTrue();

    $this->actingAsPortalUser('admin', 10);

    $adminDashboard = $this->get('/portal/dashboard')->assertOk();
    $adminDashboard->assertSee('Ringkasan Portal');
    $adminDashboard->assertSeeText('Referral & Webhook');
    $adminDashboard->assertDontSeeText('Signing Key');
    $adminDashboard->assertSee(route('portal.tagihans.index'));

    $this->actingAsPortalUser('member', 10);

    $memberDashboard = $this->get('/portal/dashboard')->assertOk();
    $memberDashboard->assertSee(route('portal.tagihans.index'));
    $memberDashboard->assertSee(route('portal.audit-logs.index'));
    $memberDashboard->assertDontSeeText('Signing Key');
    $memberDashboard->assertDontSee(route('portal.referral-notify-configs.create'));
});
