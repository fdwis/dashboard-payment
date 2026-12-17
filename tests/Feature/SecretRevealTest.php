<?php

use App\Models\SecurityEvent;
use App\Services\Support\SecretReveal;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminTestHelpers;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, AdminTestHelpers::class, PortalTestHelpers::class);

test('admin oauth client secret is shown once with no-store headers and not leaked elsewhere', function () {
    $recorded = [];
    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        if ($request->method() === 'POST') {
            return Http::response(['data' => ['client_secret' => 'admin-secret-once']], 200);
        }

        return Http::response(['data' => [
            'id' => 7,
            'client_id' => 'client-7',
            'name' => 'Client A',
            'status' => 'active',
            'grant_type' => 'client_credentials',
        ]], 200);
    });

    $this->actingAsFullAdmin('super-admin');

    $this->post('/admin/oauth-clients/7/regenerate-secret')
        ->assertRedirect('/admin/oauth-clients/7');

    $first = $this->get('/admin/oauth-clients/7')->assertOk();
    $first->assertSee('admin-secret-once');
    expect((string) $first->headers->get('Cache-Control'))->toContain('no-store')->toContain('no-cache');
    expect(substr_count($first->getContent(), 'admin-secret-once'))->toBe(1);
    expect(session(SecretReveal::SESSION_KEY))->toBeNull();

    $second = $this->get('/admin/oauth-clients/7')->assertOk();
    $second->assertDontSee('admin-secret-once');
    expect((string) $second->headers->get('Cache-Control'))->not->toContain('no-store');

    expect(SecurityEvent::all()->toJson())->not->toContain('admin-secret-once');
    expect(collect($recorded)->every(fn (ClientRequest $request): bool => ! str_contains($request->url(), 'admin-secret-once')
        && ! str_contains($request->body(), 'admin-secret-once')))->toBeTrue();
});

test('portal signing key secret is shown once with no-store headers and not leaked elsewhere', function () {
    Http::fake(function (ClientRequest $request) {
        if ($request->method() === 'POST') {
            return Http::response(['data' => ['key_id' => 'key-1', 'signing_secret' => 'portal-secret-once']], 201);
        }

        return Http::response([
            'data' => [[
                'key_id' => 'key-1',
                'status' => 'pending',
                'created_at' => '2026-12-18',
            ]],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1],
        ], 200);
    });

    $this->actingAsPortalUser('owner', 10);

    $this->post('/portal/referral-clients/5/webhook-keys')
        ->assertRedirect('/portal/referral-clients/5/webhook-keys');

    $first = $this->get('/portal/referral-clients/5/webhook-keys')->assertOk();
    $first->assertSee('portal-secret-once');
    expect((string) $first->headers->get('Cache-Control'))->toContain('no-store')->toContain('no-cache');
    expect(substr_count($first->getContent(), 'portal-secret-once'))->toBe(1);
    expect(session(SecretReveal::SESSION_KEY))->toBeNull();

    $second = $this->get('/portal/referral-clients/5/webhook-keys')->assertOk();
    $second->assertDontSee('portal-secret-once');
    expect((string) $second->headers->get('Cache-Control'))->not->toContain('no-store');

    expect(SecurityEvent::all()->toJson())->not->toContain('portal-secret-once');
});

test('secret reveal clear removes pending payload from session', function () {
    $session = $this->app['session']->driver();
    $session->start();

    $reveal = app(SecretReveal::class);
    $reveal->flash('Client Secret', 'clear-me');

    expect($session->has(SecretReveal::SESSION_KEY))->toBeTrue();
    $reveal->clear();
    expect($session->has(SecretReveal::SESSION_KEY))->toBeFalse();
    expect($reveal->consume())->toBeNull();
});
