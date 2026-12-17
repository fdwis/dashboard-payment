<?php

use App\Models\User;
use App\Services\Gateway\GatewayException;
use App\Services\Gateway\PaymentGatewayClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\Support\GatewayKeys;

beforeEach(function () {
    $this->keyPair = GatewayKeys::configure();
    $this->user = new User;
    $this->user->id = 99;
    $this->user->email = 'gateway-actor@example.test';
    $this->user->account_type = User::ACCOUNT_TYPE_INTERNAL;
    $this->user->role = User::ROLE_SUPER_ADMIN;
    $this->user->status = User::STATUS_ACTIVE;
});

test('client sends signed assertion with exact htu and body hash for json requests', function () {
    $recorded = null;

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded = $request;

        return Http::response([
            'data' => ['items' => [['id' => 1]]],
            'request_id' => 'gateway-req-1',
        ], 200, ['X-Request-Id' => 'gateway-header-1']);
    });

    $response = app(PaymentGatewayClient::class)->json(
        $this->user,
        'post',
        '/api/admin/organizations',
        ['b' => '2', 'a' => '1', 'search' => 'a b'],
        ['name' => 'Budi / Ü', 'nested' => ['active' => true]],
    );

    expect($response->status)->toBe(200);
    expect($response->successful())->toBeTrue();
    expect($response->data)->toBe([
        'data' => ['items' => [['id' => 1]]],
        'request_id' => 'gateway-req-1',
    ]);
    expect($response->requestId)->toBe('gateway-req-1');

    expect($recorded)->not->toBeNull();
    expect($recorded->method())->toBe('POST');
    expect($recorded->url())->toBe('http://gateway.test/api/admin/organizations?b=2&a=1&search=a%20b');

    $assertion = $recorded->header('X-Dashboard-Assertion')[0] ?? null;
    expect($assertion)->toBeString();
    expect(GatewayKeys::verify($assertion, $this->keyPair['public']))->toBeTrue();

    $decoded = GatewayKeys::decode($assertion);
    expect($decoded['header']['kid'])->toBe('test-kid');
    expect($decoded['payload']['sub'])->toBe('99');
    expect($decoded['payload']['htm'])->toBe('POST');
    expect($decoded['payload']['htu'])->toBe('/api/admin/organizations?b=2&a=1&search=a%20b');
    expect($decoded['payload']['body_sha256'])->toBe(hash('sha256', $recorded->body()));
    expect($recorded->body())->toBe('{"name":"Budi / Ü","nested":{"active":true}}');
    expect($recorded->header('X-Request-Id')[0] ?? null)->not->toBeNull();
    expect(json_encode($recorded->headers()).$recorded->body())->not->toContain('PRIVATE KEY');
});

test('client sends empty body hash and no body for get requests', function () {
    $recorded = null;

    Http::fake(function (ClientRequest $request) use (&$recorded) {
        $recorded = $request;

        return Http::response(['data' => ['ok' => true]], 200);
    });

    app(PaymentGatewayClient::class)->json($this->user, 'GET', '/api/portal/organization');

    $assertion = $recorded->header('X-Dashboard-Assertion')[0];
    $decoded = GatewayKeys::decode($assertion);

    expect($recorded->method())->toBe('GET');
    expect($recorded->body())->toBe('');
    expect($decoded['payload']['htm'])->toBe('GET');
    expect($decoded['payload']['htu'])->toBe('/api/portal/organization');
    expect($decoded['payload']['body_sha256'])->toBe(hash('sha256', ''));
    expect(GatewayKeys::verify($assertion, $this->keyPair['public']))->toBeTrue();
});

test('get requests retry with a fresh assertion when gateway returns 5xx', function () {
    Http::fakeSequence()
        ->push(['message' => 'temporary error'], 500)
        ->push(['data' => ['ok' => true], 'request_id' => 'req-second'], 200);

    $response = app(PaymentGatewayClient::class)->json($this->user, 'GET', '/api/admin/tagihans');

    expect($response->status)->toBe(200);
    expect($response->requestId)->toBe('req-second');
    Http::assertSentCount(2);

    $recorded = Http::recorded();
    $firstAssertion = $recorded[0][0]->header('X-Dashboard-Assertion')[0];
    $secondAssertion = $recorded[1][0]->header('X-Dashboard-Assertion')[0];
    $first = GatewayKeys::decode($firstAssertion);
    $second = GatewayKeys::decode($secondAssertion);

    expect($first['payload']['jti'])->not->toBe($second['payload']['jti']);
    expect($recorded[0][0]->header('X-Request-Id')[0])->not->toBe($recorded[1][0]->header('X-Request-Id')[0]);
    expect(GatewayKeys::verify($firstAssertion, $this->keyPair['public']))->toBeTrue();
    expect(GatewayKeys::verify($secondAssertion, $this->keyPair['public']))->toBeTrue();
});

test('get requests retry on connection errors and succeed on next attempt', function () {
    $calls = 0;

    Http::fake(function () use (&$calls) {
        $calls++;

        if ($calls === 1) {
            throw new ConnectionException('Connection timed out');
        }

        return Http::response(['data' => ['ok' => true]], 200);
    });

    $response = app(PaymentGatewayClient::class)->json($this->user, 'GET', '/api/admin/tagihans');

    expect($response->status)->toBe(200);
    expect($calls)->toBe(2);
});

test('get requests throw safe exception after connection retry attempts exhausted', function () {
    $calls = 0;

    Http::fake(function () use (&$calls) {
        $calls++;
        throw new ConnectionException('Connection timed out');
    });

    try {
        app(PaymentGatewayClient::class)->json($this->user, 'GET', '/api/admin/tagihans');
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_unavailable');
        expect($exception->statusCode)->toBe(0);
        expect($exception->requestId)->not->toBeNull();
        expect($exception->getMessage())->not->toContain('Connection timed out');
    }

    expect($calls)->toBe(2);
});

test('mutations never retry on 5xx responses', function () {
    $calls = 0;

    Http::fake(function () use (&$calls) {
        $calls++;

        return Http::response(['message' => 'error'], 500);
    });

    try {
        app(PaymentGatewayClient::class)->json($this->user, 'POST', '/api/admin/organizations', [], ['name' => 'Org']);
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_unavailable');
        expect($exception->statusCode)->toBe(500);
    }

    expect($calls)->toBe(1);
    Http::assertSentCount(1);
});

test('mutations never retry on connection errors', function () {
    $calls = 0;

    Http::fake(function () use (&$calls) {
        $calls++;
        throw new ConnectionException('timed out');
    });

    try {
        app(PaymentGatewayClient::class)->json($this->user, 'PATCH', '/api/admin/organizations/1', [], ['name' => 'Org']);
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_unavailable');
        expect($exception->statusCode)->toBe(0);
    }

    expect($calls)->toBe(1);
});

test('client maps gateway error statuses to safe exceptions and field errors', function () {
    $client = app(PaymentGatewayClient::class);
    $responseStatus = 401;
    $responsePayload = [];
    $responseHeaders = [];

    Http::fake(function () use (&$responseStatus, &$responsePayload, &$responseHeaders) {
        return Http::response($responsePayload, $responseStatus, $responseHeaders);
    });

    $cases = [
        [401, ['message' => 'Unauthenticated'], 'unauthenticated', 401],
        [403, ['message' => 'Forbidden'], 'forbidden', 403],
        [404, ['message' => 'Not found'], 'not_found', 404],
        [409, ['message' => 'Kode referal terkunci.'], 'conflict', 409],
        [429, ['message' => 'Too many'], 'rate_limited', 429],
        [503, ['message' => 'Service unavailable'], 'gateway_unavailable', 503],
        [422, ['message' => 'Unprocessable', 'errors' => ['url' => ['URL tidak valid.']]], 'validation_failed', 422],
        [429, ['message' => 'rate limited'], 'rate_limited', 429],
    ];

    foreach ($cases as [$status, $payload, $expectedKey, $expectedStatus]) {
        $responseStatus = $status;
        $responsePayload = $payload;
        $responseHeaders = $status === 429
            ? ['X-Request-Id' => 'req-'.$status, 'Retry-After' => '30']
            : ['X-Request-Id' => 'req-'.$status];

        try {
            $client->json($this->user, 'POST', '/api/admin/organizations', [], ['name' => 'Org']);
            $this->fail('Expected GatewayException for status '.$status);
        } catch (GatewayException $exception) {
            expect($exception->errorKey)->toBe($expectedKey);
            expect($exception->statusCode)->toBe($expectedStatus);
            expect($exception->requestId)->toBe('req-'.$status);
            expect($exception->getMessage())->not->toContain('PRIVATE KEY');

            if ($expectedStatus === 422) {
                expect($exception->fieldErrors)->toBe(['url' => ['URL tidak valid.']]);
            }

            if ($expectedStatus === 429 && isset($payload['message']) && $payload['message'] === 'rate limited') {
                expect($exception->retryAfterSeconds)->toBe(30);
            }
        }
    }
});

test('client rejects invalid json responses and handles empty success body', function () {
    $client = app(PaymentGatewayClient::class);

    Http::fake(function (ClientRequest $request) {
        if (str_ends_with($request->url(), '/api/admin/tagihans')) {
            return Http::response('<html>not json</html>', 200);
        }

        return Http::response('', 204);
    });

    try {
        $client->json($this->user, 'GET', '/api/admin/tagihans');
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('invalid_response');
        expect($exception->statusCode)->toBe(502);
    }

    $response = $client->json($this->user, 'DELETE', '/api/admin/organizations/1');

    expect($response->status)->toBe(204);
    expect($response->data)->toBe([]);
});

test('client maps configuration errors to safe gateway exception', function () {
    config([
        'gateway.assertion.active_kid' => 'broken-kid',
        'gateway.assertion.private_keys' => ['broken-kid' => 'invalid-pem-value'],
    ]);

    try {
        app(PaymentGatewayClient::class)->json($this->user, 'GET', '/api/admin/tagihans');
        $this->fail('Expected GatewayException');
    } catch (GatewayException $exception) {
        expect($exception->errorKey)->toBe('gateway_configuration');
        expect($exception->getMessage())->not->toContain('invalid-pem-value');
        expect($exception->getMessage())->not->toContain('PRIVATE KEY');
    }

    Http::assertNothingSent();
});
