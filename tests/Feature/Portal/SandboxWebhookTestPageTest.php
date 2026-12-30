<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\GatewayKeys;
use Tests\Support\PortalTestHelpers;
use Tests\Support\UsesGatewayDatabase;

uses(UsesGatewayDatabase::class, PortalTestHelpers::class);

beforeEach(function (): void {
    GatewayKeys::configure();

    config([
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'sandbox_environment.banner.enabled' => true,
    ]);

    Http::preventStrayRequests();
});

/**
 * @param  list<ClientRequest>  $recorded
 */
function fakeSandboxWebhookTestPageEndpoints(
    array &$recorded,
    ?callable $webhookResponse = null,
    ?callable $statusResponse = null,
): void {
    Http::fake(function (ClientRequest $request) use (&$recorded, $webhookResponse, $statusResponse) {
        $recorded[] = $request;

        if (str_contains($request->url(), '/api/portal/organization')) {
            return Http::response([
                'data' => [
                    'id' => 10,
                    'name' => 'Org Portal Sandbox',
                    'status' => 'active',
                    'code_referal' => '123456',
                ],
            ], 200);
        }

        if (str_ends_with($request->url(), '/api/portal/sandbox/status')) {
            if ($statusResponse !== null) {
                return $statusResponse($request);
            }

            return Http::response([
                'data' => [
                    'environment' => 'sandbox',
                    'last_reset_at' => null,
                    'last_reset_reason' => null,
                ],
            ], 200);
        }

        if (str_contains($request->url(), '/api/portal/sandbox/bills/')) {
            if ($webhookResponse !== null) {
                return $webhookResponse($request);
            }

            return Http::response([
                'data' => [
                    'payload' => [
                        'bill_code' => 'BILL-SANDBOX-0001',
                        'status_code' => '200',
                        'amount' => '150000.00',
                        'signature_key' => 'signature-value',
                        'event_id' => '11111111-1111-4111-8111-111111111111',
                        'va_no' => '8808123456789',
                        'trx_date' => '2026-12-30 09:45:00',
                        'payment_channel' => 'VA',
                    ],
                    'key_id' => 'key-123',
                    'effective_url' => 'https://client.example/notify',
                    'effective_url_available' => true,
                ],
            ], 200);
        }

        return Http::response(['message' => 'unexpected'], 500);
    });
}

/**
 * @param  list<ClientRequest>  $recorded
 * @return list<ClientRequest>
 */
function sandboxWebhookTestRequestsForTest(array $recorded, string $needle): array
{
    return array_values(array_filter(
        $recorded,
        static fn (ClientRequest $request): bool => str_contains($request->url(), $needle),
    ));
}

function sandboxWebhookTestAssertionHeader(ClientRequest $request, string $name): ?string
{
    foreach ($request->headers() as $headerName => $values) {
        if (strcasecmp($headerName, $name) !== 0) {
            continue;
        }

        if (is_array($values)) {
            return is_string($values[0] ?? null) ? $values[0] : null;
        }

        return is_string($values) ? $values : null;
    }

    return null;
}

test('owner and admin see Webhook Test menu and page while member is forbidden and menu hidden', function (): void {
    $recorded = [];
    fakeSandboxWebhookTestPageEndpoints($recorded);

    $this->actingAsPortalUser('owner', 10);
    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertSee('Webhook Test')
        ->assertSee(route('portal.sandbox.webhook-test.index'));
    $this->get('/portal/sandbox/webhook-test')
        ->assertOk()
        ->assertSee('Webhook Test')
        ->assertSee('Generate Payload')
        ->assertSee('Kirim Test Webhook')
        ->assertSee('name="bill_code"', false)
        ->assertSee('name="event_id"', false)
        ->assertSee('name="trx_date"', false)
        ->assertSee('name="payment_channel"', false);

    $this->actingAsPortalUser('admin', 10);
    $this->get('/portal/sandbox/webhook-test')->assertOk();

    $this->actingAsPortalUser('member', 10);
    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertDontSee('Webhook Test')
        ->assertDontSee(route('portal.sandbox.webhook-test.index'));
    $this->get('/portal/sandbox/webhook-test')->assertForbidden();
    $this->post('/portal/sandbox/webhook-test', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'action' => 'payload',
    ])->assertForbidden();
    $this->post('/portal/sandbox/webhook-test/send', [
        'bill_code' => 'BILL-SANDBOX-0001',
    ])->assertForbidden();

    expect(sandboxWebhookTestRequestsForTest($recorded, '/api/portal/sandbox/bills/'))->toHaveCount(0);
});

test('webhook test page is unavailable outside the sandbox environment', function (): void {
    $recorded = [];
    fakeSandboxWebhookTestPageEndpoints($recorded);
    $this->actingAsPortalUser('owner', 10);
    config([
        'app.env' => 'production',
        'sandbox_environment.environment.name' => 'production',
        'sandbox_environment.environment.is_sandbox' => false,
    ]);

    $this->get('/portal/sandbox/webhook-test')->assertNotFound();
    $this->post('/portal/sandbox/webhook-test', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'action' => 'payload',
    ])->assertNotFound();
    $this->get('/portal/dashboard')
        ->assertOk()
        ->assertDontSee('Webhook Test');

    expect(sandboxWebhookTestRequestsForTest($recorded, '/api/portal/sandbox/bills/'))->toHaveCount(0);
});

test('generate payload calls gateway endpoint with portal assertion and displays payload details', function (): void {
    $recorded = [];
    $eventId = (string) Str::uuid();

    fakeSandboxWebhookTestPageEndpoints($recorded, static fn () => Http::response([
        'data' => [
            'payload' => [
                'bill_code' => 'BILL-SANDBOX-0001',
                'status_code' => '200',
                'amount' => '150000.00',
                'signature_key' => 'signature-value',
                'event_id' => $eventId,
                'va_no' => '8808123456789',
                'trx_date' => '2026-12-30 09:45:00',
                'payment_channel' => 'VA',
                'server_key' => 'server-secret-must-not-show',
            ],
            'key_id' => 'key-123',
            'effective_url' => 'https://client.example/notify',
            'effective_url_available' => true,
            'server_key' => 'server-secret-must-not-show',
        ],
    ], 200));

    $user = $this->actingAsPortalUser('owner', 10);

    $response = $this->post('/portal/sandbox/webhook-test', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'event_id' => $eventId,
        'trx_date' => '2026-12-30 09:45:00',
        'payment_channel' => 'VA',
        'action' => 'payload',
    ]);

    $response->assertOk()
        ->assertSee('Hasil Generate Payload')
        ->assertSee('key-123')
        ->assertSee('https://client.example/notify')
        ->assertSee('BILL-SANDBOX-0001')
        ->assertSee($eventId)
        ->assertSee('signature_key')
        ->assertSee('150000.00')
        ->assertDontSee('server-secret-must-not-show');

    $webhookRequests = sandboxWebhookTestRequestsForTest($recorded, '/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-payload');

    expect($webhookRequests)->toHaveCount(1);

    $request = $webhookRequests[0];
    $rawBody = $request->body();

    expect($request->method())->toBe('POST')
        ->and($request->url())->toBe('http://gateway.test/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-payload')
        ->and(json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR))->toBe([
            'event_id' => $eventId,
            'trx_date' => '2026-12-30 09:45:00',
            'payment_channel' => 'VA',
        ])
        ->and(sandboxWebhookTestAssertionHeader($request, 'X-Sandbox-Service-Assertion'))->toBeNull();

    $assertion = sandboxWebhookTestAssertionHeader($request, 'X-Dashboard-Assertion');

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();

    $decoded = GatewayKeys::decode((string) $assertion);

    expect($decoded['payload']['sub'])->toBe((string) $user->id)
        ->and($decoded['payload']['htm'])->toBe('POST')
        ->and($decoded['payload']['htu'])->toBe('/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-payload')
        ->and($decoded['payload']['body_sha256'])->toBe(hash('sha256', $rawBody));
});

test('generate payload omits empty optional fields from gateway request body', function (): void {
    $recorded = [];
    fakeSandboxWebhookTestPageEndpoints($recorded);
    $this->actingAsPortalUser('owner', 10);

    $this->post('/portal/sandbox/webhook-test/payload', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'event_id' => '',
        'trx_date' => '   ',
        'payment_channel' => '',
    ])->assertOk()
        ->assertSee('Hasil Generate Payload');

    $webhookRequests = sandboxWebhookTestRequestsForTest($recorded, '/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-payload');

    expect($webhookRequests)->toHaveCount(1)
        ->and($webhookRequests[0]->body())->toBe('');
});

test('send test webhook calls gateway endpoint and displays notify log result', function (): void {
    $recorded = [];
    $eventId = (string) Str::uuid();

    fakeSandboxWebhookTestPageEndpoints($recorded, static fn () => Http::response([
        'data' => [
            'notify_log_id' => 77,
            'bill_code' => 'BILL-SANDBOX-0001',
            'event_id' => $eventId,
            'status' => 'sent',
            'endpoint' => 'https://client.example/notify',
        ],
    ], 202));

    $user = $this->actingAsPortalUser('admin', 10);

    $response = $this->post('/portal/sandbox/webhook-test', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'event_id' => $eventId,
        'trx_date' => '2026-12-30 09:45:00',
        'payment_channel' => 'VA',
        'action' => 'send',
    ]);

    $response->assertOk()
        ->assertSee('Hasil Kirim Test Webhook')
        ->assertSee('Notify Log ID')
        ->assertSee('77')
        ->assertSee($eventId)
        ->assertSee('https://client.example/notify')
        ->assertSee('Terkirim');

    $webhookRequests = sandboxWebhookTestRequestsForTest($recorded, '/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-send');

    expect($webhookRequests)->toHaveCount(1);

    $request = $webhookRequests[0];
    $rawBody = $request->body();

    expect($request->method())->toBe('POST')
        ->and($request->url())->toBe('http://gateway.test/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-send')
        ->and(json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR))->toBe([
            'event_id' => $eventId,
            'trx_date' => '2026-12-30 09:45:00',
            'payment_channel' => 'VA',
        ]);

    $assertion = sandboxWebhookTestAssertionHeader($request, 'X-Dashboard-Assertion');

    expect($assertion)->toBeString()->not->toBeEmpty()
        ->and(GatewayKeys::verify((string) $assertion, GatewayKeys::pair()['public']))->toBeTrue();

    $decoded = GatewayKeys::decode((string) $assertion);

    expect($decoded['payload']['sub'])->toBe((string) $user->id)
        ->and($decoded['payload']['htu'])->toBe('/api/portal/sandbox/bills/BILL-SANDBOX-0001/webhook-send')
        ->and($decoded['payload']['body_sha256'])->toBe(hash('sha256', $rawBody));

    $this->post('/portal/sandbox/webhook-test/send', [
        'bill_code' => 'BILL-SANDBOX-0001',
    ])->assertOk()
        ->assertSee('Hasil Kirim Test Webhook');
});

test('gateway webhook errors are displayed safely', function (int $status, string $expectedMessage): void {
    $recorded = [];
    fakeSandboxWebhookTestPageEndpoints($recorded, static fn () => Http::response([
        'message' => 'gateway error with secret-detail',
        'error' => ['field' => ['secret-error-detail']],
    ], $status));

    $this->actingAsPortalUser('owner', 10);

    $response = $this->post('/portal/sandbox/webhook-test', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'action' => 'payload',
    ]);

    $response->assertOk()
        ->assertSee('Webhook Test')
        ->assertSee($expectedMessage)
        ->assertDontSee('secret-detail')
        ->assertDontSee('secret-error-detail')
        ->assertDontSee('Hasil Generate Payload');
})->with([
    'not found' => [404, 'Tagihan tidak ditemukan'],
    'conflict' => [409, 'Permintaan webhook test ditolak'],
    'validation' => [422, 'Opsi webhook test tidak valid'],
    'rate limited' => [429, 'Terlalu banyak permintaan webhook test'],
    'server error' => [500, 'Layanan API Sandbox sedang tidak dapat diakses'],
]);

test('webhook test handles connection failures safely', function (): void {
    $recorded = [];
    fakeSandboxWebhookTestPageEndpoints($recorded, static function (): void {
        throw new ConnectionException('timeout with secret-detail');
    });

    $this->actingAsPortalUser('owner', 10);

    $this->post('/portal/sandbox/webhook-test', [
        'bill_code' => 'BILL-SANDBOX-0001',
        'action' => 'send',
    ])->assertOk()
        ->assertSee('Layanan API Sandbox sedang tidak dapat diakses')
        ->assertDontSee('secret-detail');
});

test('webhook test form validates bill code and optional fields locally', function (): void {
    $recorded = [];
    fakeSandboxWebhookTestPageEndpoints($recorded);
    $this->actingAsPortalUser('owner', 10);

    $this->from('/portal/sandbox/webhook-test')
        ->post('/portal/sandbox/webhook-test', [
            'bill_code' => '',
            'event_id' => 'not-a-uuid',
            'trx_date' => '2026-02-30 10:00:00',
            'payment_channel' => str_repeat('A', 101),
            'action' => 'send',
        ])
        ->assertRedirect('/portal/sandbox/webhook-test')
        ->assertSessionHasErrors(['bill_code', 'event_id', 'trx_date', 'payment_channel']);

    expect(sandboxWebhookTestRequestsForTest($recorded, '/api/portal/sandbox/bills/'))->toHaveCount(0);
});
