<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class, AdminTestHelpers::class);

test('all external roles can read audit logs with filters and redacted metadata', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if (str_ends_with($request->url(), '/api/portal/audit-logs/7')) {
            return Http::response(['data' => [
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 10,
                'request_id' => 'req-7',
                'metadata' => [
                    'visible' => '<b>aman</b>',
                    'password' => 'secret-password',
                    'nested' => [
                        'client_secret' => 'hidden-secret',
                        'token' => 'token-secret',
                        'assertion' => 'assertion-secret',
                    ],
                    'private_key' => "-----BEGIN PRIVATE KEY-----\nRAHASIA\n-----END PRIVATE KEY-----",
                ],
            ]], 200);
        }

        return Http::response([
            'data' => [[
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 10,
                'request_id' => 'req-7',
                'metadata' => ['client_secret' => 'hidden-secret'],
                'created_at' => '2026-12-18 12:00:00',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });

    foreach (['owner', 'admin', 'member'] as $role) {
        $this->actingAsPortalUser($role, 10);

        $index = $this->get('/portal/audit-logs?subject_type=organization&subject_id=7&event=organization.updated&date_from=2026-01-01&date_to=2026-01-31&organization_id=999')
            ->assertOk();
        $index->assertSee('organization.updated');
        $index->assertSee('req-7');
        $index->assertDontSee('hidden-secret');

        $detail = $this->get('/portal/audit-logs/7')->assertOk();
        $detail->assertSee('organization.updated');
        $detail->assertSee('&lt;b&gt;aman&lt;/b&gt;', false);
        $detail->assertDontSee('<b>aman</b>', false);
        $detail->assertDontSee('secret-password');
        $detail->assertDontSee('hidden-secret');
        $detail->assertDontSee('token-secret');
        $detail->assertDontSee('assertion-secret');
        $detail->assertDontSee('BEGIN PRIVATE KEY');
        $detail->assertDontSee('RAHASIA');
    }

    expect($recorded)->toHaveCount(6);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/audit-logs?subject_type=organization&subject_id=7&event=organization.updated&date_from=2026-01-01&date_to=2026-01-31');
    expect($recorded[1]->url())->toBe('http://gateway.test/api/portal/audit-logs/7');
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && ! str_contains($request->url(), 'organization_id')))->toBeTrue();
});

test('portal audit logs reject internal users', function () {
    Http::fake();
    $this->actingAsFullAdmin('staff');

    $this->get('/portal/audit-logs')->assertForbidden();
    $this->get('/portal/audit-logs/7')->assertForbidden();

    Http::assertNothingSent();
});

test('portal audit log detail returns generic not found for cross tenant access', function () {
    Http::fake(function () {
        return Http::response(['message' => 'Audit tenant lain.'], 404);
    });
    $this->actingAsPortalUser('member', 10);

    $response = $this->get('/portal/audit-logs/999')->assertStatus(404);
    $response->assertSee('Data Tidak Ditemukan');
    $response->assertDontSee('Audit tenant lain.');
});
