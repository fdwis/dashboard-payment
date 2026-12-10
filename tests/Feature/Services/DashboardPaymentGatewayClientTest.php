<?php

use App\Services\PaymentGateway\DashboardPaymentGatewayClient;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use GuzzleHttp\Psr7\Uri;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    $key = openssl_pkey_new([
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);

    expect($key)->not->toBeFalse();

    $details = openssl_pkey_get_details($key);
    $privateKey = '';

    expect(openssl_pkey_export($key, $privateKey))->toBeTrue();

    $this->publicKey = $details['key'];
    $this->activeKid = 'gateway-client-test-key';

    config([
        'services.payment_gateway.base_url' => 'https://gateway.test',
        'services.payment_gateway.connect_timeout' => 3,
        'services.payment_gateway.timeout' => 15,
        'services.payment_gateway.assertion.issuer' => 'https://dashboard.test',
        'services.payment_gateway.assertion.audience' => 'payment-gateway-api',
        'services.payment_gateway.assertion.active_kid' => $this->activeKid,
        'services.payment_gateway.assertion.private_keys' => [
            $this->activeKid => $privateKey,
        ],
    ]);

    Carbon::setTestNow('2026-12-10 12:00:00 UTC');
    JWT::$timestamp = Carbon::now()->timestamp;
});

afterEach(function (): void {
    Carbon::setTestNow();
    JWT::$timestamp = null;
});

it('signs the exact final request method target and raw body', function (): void {
    Http::preventStrayRequests();

    $requests = [];

    Http::fake([
        'gateway.test/*' => function (Request $request) use (&$requests) {
            $requests[] = $request;

            return Http::response(['ok' => true]);
        },
    ]);

    $client = app(DashboardPaymentGatewayClient::class);
    $rawTarget = '/api/admin/items?b=2&a=%2f&a=x%20y';
    $rawBody = "{ \"value\" : 7 }\n";

    $client->send('POST', $rawTarget, $rawBody, 42);
    $client->send('GET', '/api/admin/profile?empty=', '', 42);

    expect($requests)->toHaveCount(2);

    $claims = [];

    foreach ($requests as $request) {
        $psrRequest = $request->toPsrRequest();
        $assertionHeaders = $request->header('X-Dashboard-Assertion');

        expect($assertionHeaders)->toHaveCount(1);

        $headers = new stdClass;
        $claims[] = JWT::decode(
            $assertionHeaders[0],
            new Key($this->publicKey, 'RS256'),
            $headers,
        );

        expect($headers->alg)->toBe('RS256')
            ->and($headers->kid)->toBe($this->activeKid)
            ->and($claims[array_key_last($claims)]->htm)->toBe($psrRequest->getMethod())
            ->and($claims[array_key_last($claims)]->htu)->toBe($psrRequest->getRequestTarget())
            ->and($claims[array_key_last($claims)]->body_sha256)->toBe(hash('sha256', $request->body()));
    }

    expect($requests[0]->toPsrRequest()->getRequestTarget())->toBe($rawTarget)
        ->and($requests[0]->body())->toBe($rawBody)
        ->and($claims[0]->jti)->not->toBe($claims[1]->jti)
        ->and($claims[1]->body_sha256)->toBe('e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855');
});

it('does not automatically retry a failed request', function (): void {
    Http::preventStrayRequests();
    Http::fake(['gateway.test/*' => Http::failedConnection()]);

    expect(fn () => app(DashboardPaymentGatewayClient::class)
        ->send('GET', '/api/admin/profile', '', 42))
        ->toThrow(ConnectionException::class);

    Http::assertSentCount(1);
});

it('does not follow redirects using the original request assertion', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'gateway.test/*' => Http::response('', 302, [
            'Location' => 'https://gateway.test/api/admin/redirected',
        ]),
    ]);

    $response = app(DashboardPaymentGatewayClient::class)
        ->send('GET', '/api/admin/profile', '', 42);

    expect($response->status())->toBe(302);

    Http::assertSentCount(1);
});

it('rejects a request whose target is changed by middleware before signing', function (): void {
    Http::preventStrayRequests();
    Http::fake(['gateway.test/*' => Http::response(['ok' => true])]);
    Http::globalRequestMiddleware(fn ($request) => $request->withUri(
        new Uri('https://gateway.test/changed'),
    ));

    expect(fn () => app(DashboardPaymentGatewayClient::class)
        ->send('GET', '/api/admin/profile', '', 42))
        ->toThrow(RuntimeException::class, 'Payment Gateway request changed before signing.');

    Http::assertNothingSent();
});

it('rejects an HTTP gateway URL in production', function (): void {
    $this->app['env'] = 'production';
    config(['services.payment_gateway.base_url' => 'http://gateway.test']);
    Http::preventStrayRequests();

    expect(fn () => app(DashboardPaymentGatewayClient::class)
        ->send('GET', '/api/admin/profile', '', 42))
        ->toThrow(InvalidArgumentException::class, 'Payment Gateway base URL must use HTTPS in production.');

    Http::assertNothingSent();
});

it('allows HTTP gateway URLs in local and development environments', function (string $environment): void {
    $this->app['env'] = $environment;
    config(['services.payment_gateway.base_url' => 'http://gateway.test']);
    Http::preventStrayRequests();
    Http::fake(['gateway.test/*' => Http::response(['ok' => true])]);

    $response = app(DashboardPaymentGatewayClient::class)
        ->send('GET', '/api/admin/profile', '', 42);

    expect($response->successful())->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'http://gateway.test/api/admin/profile');
})->with(['local', 'development']);

it('allows HTTPS gateway URLs in production', function (): void {
    $this->app['env'] = 'production';
    Http::preventStrayRequests();
    Http::fake(['gateway.test/*' => Http::response(['ok' => true])]);

    $response = app(DashboardPaymentGatewayClient::class)
        ->send('GET', '/api/admin/profile', '', 42);

    expect($response->successful())->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://gateway.test/api/admin/profile');
});
