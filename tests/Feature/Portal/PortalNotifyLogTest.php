<?php

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

test('all roles can read notify logs with filters and redacted payload', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if (str_ends_with($request->url(), '/api/portal/notify-logs/1')) {
            return Http::response(['data' => [
                'id' => 1,
                'status' => 'failed',
                'endpoint' => 'https://hook.example.test',
                'payload' => [
                    'secret' => 'very-secret-value',
                    'client_secret' => 'hidden-secret',
                    'nested' => ['token' => 'token-secret'],
                    'visible' => '<b>aman</b>',
                ],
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
                'payload' => ['secret' => 'very-secret-value', 'client_secret' => 'hidden-secret'],
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });

    foreach (['owner', 'admin', 'member'] as $role) {
        $this->actingAsPortalUser($role, 10);

        $index = $this->get('/portal/notify-logs?status=failed&transaction_id=REF-1&event_id=evt-1&endpoint=hook')->assertOk();
        $index->assertSee('REF-1');
        $index->assertSee('evt-1');
        $index->assertDontSee('very-secret-value');
        $index->assertDontSee('hidden-secret');

        $detail = $this->get('/portal/notify-logs/1')->assertOk();
        $detail->assertSee('&lt;b&gt;aman&lt;/b&gt;', false);
        $detail->assertDontSee('<b>aman</b>', false);
        $detail->assertDontSee('very-secret-value');
        $detail->assertDontSee('hidden-secret');
        $detail->assertDontSee('token-secret');

        if ($role === 'member') {
            $index->assertDontSee(route('portal.notify-logs.retry-failed'));
            $detail->assertDontSee(route('portal.notify-logs.retry', 1));
        } else {
            $index->assertSee(route('portal.notify-logs.retry-failed'));
            $index->assertSee('Retry Notify Gagal');
            $index->assertSee('data-confirm-title="Retry semua notify gagal?"', false);
            $detail->assertSee(route('portal.notify-logs.retry', 1));
            $detail->assertSee('data-confirm-title="Retry notify?"', false);
        }
    }

    expect($recorded)->toHaveCount(6);
    expect($recorded[0]->url())->toBe('http://gateway.test/api/portal/notify-logs?status=failed&transaction_id=REF-1&event_id=evt-1&endpoint=hook');
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => $request->method() === 'GET'
        && str_starts_with($request->url(), 'http://gateway.test/api/portal/notify-logs')))->toBeTrue();
});

test('member cannot retry notify logs', function () {
    Http::fake();
    $this->actingAsPortalUser('member', 10);

    $this->from('/portal/notify-logs/1')->post('/portal/notify-logs/1/retry')->assertForbidden();
    $this->from('/portal/notify-logs')->post('/portal/notify-logs/retry-failed')->assertForbidden();

    Http::assertNothingSent();
});

test('owner and admin can retry single and batch notify logs', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $this->from('/portal/notify-logs/1')
        ->post('/portal/notify-logs/1/retry', [
            'snapshot' => 'snap-1',
            'endpoint' => 'https://hook.example.test',
            'endpoint_version' => 'v2',
            'updated_at' => '2026-12-18',
            'organization_id' => 999,
        ])
        ->assertRedirect('/portal/notify-logs/1')
        ->assertSessionHas('status', 'Permintaan retry notify telah dikirim.');

    $this->from('/portal/notify-logs')
        ->post('/portal/notify-logs/retry-failed', [
            'snapshot' => 'snap-batch',
            'organization_id' => 999,
        ])
        ->assertRedirect('/portal/notify-logs')
        ->assertSessionHas('status', 'Permintaan retry batch notify gagal telah dikirim.');

    $this->actingAsPortalUser('admin', 10);

    $this->from('/portal/notify-logs/1')
        ->post('/portal/notify-logs/1/retry')
        ->assertRedirect('/portal/notify-logs/1');

    $single = collect($recorded)->first(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/notify-logs/1/retry'));
    expect($single->method())->toBe('POST');
    expect($single->url())->toBe('http://gateway.test/api/portal/notify-logs/1/retry');
    expect(json_decode($single->body(), true))->toBe([
        'snapshot' => 'snap-1',
        'endpoint' => 'https://hook.example.test',
        'endpoint_version' => 'v2',
        'updated_at' => '2026-12-18',
    ]);

    $batch = collect($recorded)->first(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/notify-logs/retry-failed'));
    expect($batch->method())->toBe('POST');
    expect($batch->url())->toBe('http://gateway.test/api/portal/notify-logs/retry-failed');
    expect(json_decode($batch->body(), true))->toBe(['snapshot' => 'snap-batch']);

    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'organization_id')
        && ! str_contains($request->body(), 'organization_id')))->toBeTrue();
});

test('notify log retry maps stale snapshot conflict error', function () {
    Http::fake(function () {
        return Http::response(['message' => 'Snapshot endpoint usang.'], 409);
    });
    $this->actingAsPortalUser('owner', 10);

    $this->from('/portal/notify-logs/1')
        ->post('/portal/notify-logs/1/retry')
        ->assertRedirect('/portal/notify-logs/1')
        ->assertSessionHas('error', 'Snapshot endpoint usang.');
});
