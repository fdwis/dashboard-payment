<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('internal staff can view audit logs with redacted metadata', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'GET' && str_contains($request->url(), '/api/admin/audit-logs/7')) {
            return Http::response(['data' => [
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 4,
                'request_id' => 'req-7',
                'metadata' => [
                    'visible' => 'aman',
                    'password' => 'secret-password',
                    'nested' => ['client_secret' => 'hidden-secret', 'token' => 'token-secret'],
                ],
            ]], 200);
        }

        return Http::response([
            'data' => [[
                'id' => 7,
                'event' => 'organization.updated',
                'actor_user_id' => 3,
                'organization_id' => 4,
                'request_id' => 'req-7',
                'metadata' => ['client_secret' => 'hidden-secret'],
                'created_at' => '2026-12-18 12:00:00',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 25, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $index = $this->get('/admin/audit-logs?event=organization.updated&actor_user_id=3&per_page=25')
        ->assertOk()
        ->assertSee('organization.updated')
        ->assertSee('req-7')
        ->assertDontSee('hidden-secret')
        ->assertSee('data-per-page-form', false)
        ->assertSee('<option value="25" selected>25 baris</option>', false);

    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/audit-logs?actor_user_id=3&event=organization.updated&per_page=25');

    $detail = $this->get('/admin/audit-logs/7')->assertOk();
    $detail->assertSee('organization.updated');
    $detail->assertSee('aman');
    $detail->assertDontSee('secret-password');
    $detail->assertDontSee('hidden-secret');
    $detail->assertDontSee('token-secret');
});

test('audit log pages reject external users', function () {
    Http::fake();
    $owner = User::factory()->externalOwner(2)->create();
    $this->actingAs($owner)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/admin/audit-logs')
        ->assertForbidden();

    Http::assertNothingSent();
});
