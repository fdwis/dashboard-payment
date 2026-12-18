<?php

use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class);

test('notify log list and detail redact sensitive payload', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'GET' && str_contains($request->url(), '/api/admin/notify-logs/1')) {
            return Http::response(['data' => [
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'payload' => ['secret' => 'very-secret-value', 'client_secret' => 'hidden-secret', 'nested' => ['token' => 'token-secret'], 'visible' => 'aman'],
                'response_body' => ['message' => 'ok'],
                'attempts' => 2,
            ]], 200);
        }

        return Http::response([
            'data' => [[
                'id' => 1,
                'transaction_id' => 'REF-1',
                'event_id' => 'evt-1',
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'attempts' => 2,
                'payload' => ['secret' => 'very-secret-value', 'client_secret' => 'hidden-secret', 'nested' => ['token' => 'token-secret']],
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });
    $this->actingAsFullAdmin('staff');

    $index = $this->get('/admin/notify-logs?status=failed&endpoint=hook')->assertOk();
    $index->assertSee('REF-1');
    $index->assertSee('evt-1');
    $index->assertDontSee('very-secret-value');
    $index->assertDontSee('hidden-secret');
    $index->assertDontSee('token-secret');

    $detail = $this->get('/admin/notify-logs/1')->assertOk();
    $detail->assertSee('aman');
    $detail->assertDontSee('very-secret-value');
    $detail->assertDontSee('hidden-secret');
    $detail->assertDontSee('token-secret');
});

test('staff and super admin can request single and batch retry', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(['data' => ['ok' => true]], 200);
    });
    $this->actingAsFullAdmin('staff');

    $this->from('/admin/notify-logs')->post('/admin/notify-logs/1/retry')->assertRedirect('/admin/notify-logs');
    $this->from('/admin/notify-logs')->post('/admin/notify-logs/retry-failed')->assertRedirect('/admin/notify-logs');

    expect($recorded[0]->url())->toBe('http://gateway.test/api/admin/notify-logs/1/retry');
    expect($recorded[1]->url())->toBe('http://gateway.test/api/admin/notify-logs/retry-failed');
    expect($recorded[0]->method())->toBe('POST');
});

test('notify log retry maps stale snapshot conflict error', function () {
    Http::fake(function () {
        return Http::response(['message' => 'Snapshot endpoint usang.'], 409);
    });
    $this->actingAsFullAdmin('staff');

    $this->from('/admin/notify-logs/1')
        ->post('/admin/notify-logs/1/retry')
        ->assertRedirect('/admin/notify-logs/1')
        ->assertSessionHas('error', 'Snapshot endpoint usang.');
});

test('notify logs are not accessible to external users', function () {
    Http::fake();
    $owner = User::factory()->externalOwner(2)->create();
    $this->actingAs($owner)
        ->withSession([
            'auth.mfa_pending' => null,
            'auth.full_login_at' => now()->toIso8601String(),
            'auth.last_activity_at' => now()->toIso8601String(),
        ])
        ->get('/admin/notify-logs')
        ->assertForbidden();

    Http::assertNothingSent();
});
