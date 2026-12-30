<?php

use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Sandbox\SandboxInternalApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\GatewayKeys;

beforeEach(function () {
    GatewayKeys::configure();

    $pair = GatewayKeys::pair();

    config([
        'app.env' => 'sandbox',
        'sandbox_environment.environment.name' => 'sandbox',
        'sandbox_environment.environment.is_sandbox' => true,
        'sandbox_environment.service_assertion.issuer' => 'sandbox-dashboard',
        'sandbox_environment.service_assertion.audience' => 'sandbox-gateway-internal',
        'sandbox_environment.service_assertion.active_kid' => 'service-kid-1',
        'sandbox_environment.service_assertion.private_keys' => ['service-kid-1' => $pair['private']],
    ]);

    $this->app['env'] = 'sandbox';
    Http::preventStrayRequests();
});

function sandboxClientHeader(ClientRequest $request, string $name): ?string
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

test('calls internal sso endpoints with a valid X-Sandbox-Service-Assertion header and body binding', function (): void {
    $pair = GatewayKeys::pair();
    $recorded = [];

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $client = app(SandboxInternalApiClient::class);
    $payloads = [
        'tenants/ensure' => ['production_organization_id' => 10, 'name' => 'Org', 'code_referal' => '123456'],
        'users/ensure' => [
            'production_user_id' => 20,
            'production_organization_id' => 10,
            'name' => 'User',
            'email' => 'user@example.test',
            'organization_role' => 'owner',
            'status' => 'active',
        ],
        'users/status' => ['production_user_id' => 20, 'status' => 'inactive'],
        'users/link' => ['production_user_id' => 20, 'production_organization_id' => 10, 'sandbox_user_id' => 30],
    ];

    $responses = [
        $client->tenantsEnsure($payloads['tenants/ensure']),
        $client->usersEnsure($payloads['users/ensure']),
        $client->usersStatus($payloads['users/status']),
        $client->usersLink($payloads['users/link']),
    ];

    foreach ($responses as $response) {
        expect($response->status)->toBe(200)
            ->and($response->data)->toBe(['data' => ['ok' => true]]);
    }

    expect($recorded)->toHaveCount(4);

    foreach (array_keys($payloads) as $index => $endpoint) {
        $request = $recorded[$index];
        $expectedPath = '/api/internal/sso/'.$endpoint;
        $assertion = sandboxClientHeader($request, 'X-Sandbox-Service-Assertion');

        expect($request->method())->toBe('POST')
            ->and($request->url())->toBe('http://gateway.test'.$expectedPath)
            ->and($assertion)->toBeString()->not->toBeEmpty()
            ->and(GatewayKeys::verify((string) $assertion, $pair['public']))->toBeTrue()
            ->and(json_decode($request->body(), true, 512, JSON_THROW_ON_ERROR))->toBe($payloads[$endpoint]);

        $decoded = GatewayKeys::decode((string) $assertion);

        expect($decoded['header']['alg'])->toBe('RS256')
            ->and($decoded['header']['kid'])->toBe('service-kid-1')
            ->and($decoded['payload']['iss'])->toBe('sandbox-dashboard')
            ->and($decoded['payload']['aud'])->toBe('sandbox-gateway-internal')
            ->and($decoded['payload']['sub'])->toBe('sandbox-dashboard')
            ->and($decoded['payload']['htm'])->toBe('POST')
            ->and($decoded['payload']['htu'])->toBe($expectedPath)
            ->and($decoded['payload']['body_sha256'])->toBe(hash('sha256', $request->body()))
            ->and($decoded['payload']['exp'] - $decoded['payload']['iat'])->toBe(60);
    }
});

test('calls portal sandbox endpoints via the existing dashboard assertion client', function (): void {
    $pair = GatewayKeys::pair();
    $recorded = [];
    $actor = new User;
    $actor->id = 9;

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded[] = $request;

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $client = app(SandboxInternalApiClient::class);

    expect($client->portalSandboxStatus($actor)->status)->toBe(200)
        ->and($client->portalSandboxWebhookPayload($actor, 'BILL-1', ['event_id' => 'event-1'])->status)->toBe(200)
        ->and($client->portalSandboxWebhookSend($actor, 'BILL-1', [])->status)->toBe(200)
        ->and($recorded)->toHaveCount(3);

    expect($recorded[0]->method())->toBe('GET')
        ->and($recorded[0]->url())->toBe('http://gateway.test/api/portal/sandbox/status')
        ->and($recorded[1]->method())->toBe('POST')
        ->and($recorded[1]->url())->toBe('http://gateway.test/api/portal/sandbox/bills/BILL-1/webhook-payload')
        ->and($recorded[2]->method())->toBe('POST')
        ->and($recorded[2]->url())->toBe('http://gateway.test/api/portal/sandbox/bills/BILL-1/webhook-send');

    foreach ($recorded as $request) {
        $assertion = sandboxClientHeader($request, 'X-Dashboard-Assertion');

        expect($assertion)->toBeString()->not->toBeEmpty()
            ->and(GatewayKeys::verify((string) $assertion, $pair['public']))->toBeTrue()
            ->and(sandboxClientHeader($request, 'X-Sandbox-Service-Assertion'))->toBeNull();
    }

    $decodedPayloadRequest = GatewayKeys::decode((string) sandboxClientHeader($recorded[1], 'X-Dashboard-Assertion'));

    expect($decodedPayloadRequest['payload']['sub'])->toBe('9')
        ->and($decodedPayloadRequest['payload']['htm'])->toBe('POST')
        ->and($decodedPayloadRequest['payload']['htu'])->toBe('/api/portal/sandbox/bills/BILL-1/webhook-payload')
        ->and($decodedPayloadRequest['payload']['body_sha256'])->toBe(hash('sha256', $recorded[1]->body()))
        ->and(json_decode($recorded[1]->body(), true, 512, JSON_THROW_ON_ERROR))->toBe(['event_id' => 'event-1']);
});

test('keeps the sandbox client inactive outside sandbox or in production', function (): void {
    $client = app(SandboxInternalApiClient::class);
    $actor = new User;
    $actor->id = 9;

    config([
        'app.env' => 'testing',
        'sandbox_environment.environment.name' => 'testing',
        'sandbox_environment.environment.is_sandbox' => false,
    ]);
    $this->app['env'] = 'testing';
    Http::fake();

    expect($client->isActive())->toBeFalse();

    foreach ([
        fn () => $client->tenantsEnsure(['production_organization_id' => 10]),
        fn () => $client->portalSandboxStatus($actor),
    ] as $call) {
        try {
            $call();
            $this->fail('Expected GatewayException for inactive sandbox client.');
        } catch (GatewayException $exception) {
            expect($exception->errorKey)->toBe('gateway_configuration')
                ->and($exception->statusCode)->toBe(0);
        }
    }

    config([
        'app.env' => 'production',
        'sandbox_environment.environment.name' => 'production',
        'sandbox_environment.environment.is_sandbox' => true,
    ]);
    $this->app['env'] = 'production';

    expect($client->isActive())->toBeFalse();
    Http::assertNothingSent();
});

test('maps timeout, server, conflict, validation, and invalid response errors safely', function (): void {
    $client = app(SandboxInternalApiClient::class);
    $handler = static fn () => Http::response(['data' => ['ok' => true]], 200);

    Http::fake(function (ClientRequest $request) use (&$handler) {
        return $handler($request);
    });

    $handler = static fn () => throw new ConnectionException('timeout secret-detail');
    try {
        $client->tenantsEnsure(['production_organization_id' => 10]);
        $this->fail('Expected GatewayException for timeout.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_unavailable')
            ->and($exception->statusCode)->toBe(0)
            ->and($exception->getMessage())->not->toContain('timeout secret-detail')
            ->and($exception->requestId)->not->toBeNull();
    }

    $handler = static fn () => Http::response(['error' => 'server-secret-detail'], 500);
    try {
        $client->tenantsEnsure(['production_organization_id' => 10]);
        $this->fail('Expected GatewayException for 500.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_unavailable')
            ->and($exception->statusCode)->toBe(500)
            ->and($exception->getMessage())->not->toContain('server-secret-detail');
    }

    $handler = static fn () => Http::response(['error' => 'sandbox_email_link_required'], 409);
    try {
        $client->usersEnsure(['production_user_id' => 20]);
        $this->fail('Expected GatewayException for 409.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('conflict')
            ->and($exception->statusCode)->toBe(409)
            ->and($exception->errorCode)->toBe('sandbox_email_link_required');
    }

    $handler = static fn () => Http::response([
        'message' => 'The event id must be a valid UUID.',
        'errors' => ['event_id' => ['The event id must be a valid UUID.']],
    ], 422);
    try {
        $client->tenantsEnsure(['production_organization_id' => 10]);
        $this->fail('Expected GatewayException for 422.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('validation_failed')
            ->and($exception->fieldErrors)->toBe(['event_id' => ['The event id must be a valid UUID.']]);
    }

    $handler = static fn () => Http::response('not-json', 200);
    try {
        $client->tenantsEnsure(['production_organization_id' => 10]);
        $this->fail('Expected GatewayException for invalid response.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('invalid_response')
            ->and($exception->statusCode)->toBe(502);
    }
});

test('maps missing base url and missing service assertion configuration to safe configuration errors', function (): void {
    $client = app(SandboxInternalApiClient::class);
    Http::fake();

    config(['gateway.base_url' => '']);
    try {
        $client->tenantsEnsure(['production_organization_id' => 10]);
        $this->fail('Expected GatewayException for missing base url.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_configuration');
    }

    config(['gateway.base_url' => 'http://gateway.test']);
    config(['sandbox_environment.service_assertion.active_kid' => null]);

    try {
        $client->tenantsEnsure(['production_organization_id' => 10]);
        $this->fail('Expected GatewayException for missing signing key.');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_configuration')
            ->and($exception->getMessage())->not->toContain('PRIVATE KEY');
    }

    Http::assertNothingSent();
});
